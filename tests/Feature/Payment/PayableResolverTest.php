<?php

namespace Tests\Feature\Payment;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\PayableResolver;
use App\Modules\Payment\Services\PaymentQueryService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PayableResolverTest extends TestCase
{
    use RefreshDatabase;

    private function resolver(): PayableResolver
    {
        return app(PayableResolver::class);
    }

    /**
     * @return array<string, array{BookingStatus, ?PaymentStage}>
     */
    public static function bookingStages(): array
    {
        return [
            'pending' => [BookingStatus::Pending, null],
            'offered' => [BookingStatus::Offered, null],
            'rejected' => [BookingStatus::Rejected, null],
            'awaiting_down_payment' => [BookingStatus::AwaitingDownPayment, PaymentStage::DownPayment],
            'in_progress' => [BookingStatus::InProgress, null],
            'awaiting_confirmation' => [BookingStatus::AwaitingConfirmation, null],
            'awaiting_settlement' => [BookingStatus::AwaitingSettlement, PaymentStage::Settlement],
            'completed' => [BookingStatus::Completed, null],
            'cancelled' => [BookingStatus::Cancelled, null],
            'disputed' => [BookingStatus::Disputed, null],
        ];
    }

    #[DataProvider('bookingStages')]
    public function test_booking_due_stage_per_status(BookingStatus $status, ?PaymentStage $expected): void
    {
        $booking = Booking::factory()->create();
        $booking->forceFill(['status' => $status, 'offer_amount' => 18_000_000])->save();

        $payable = $this->resolver()->forBooking($booking->id);

        $this->assertSame($expected, $payable->dueStage);
        $this->assertSame(PayableType::Booking, $payable->type);
        $this->assertSame(18_000_000, $payable->total);
        $this->assertSame($booking->client_id, $payable->clientId);
        $this->assertSame($booking->architectProfile->user->name, $payable->architectName);
        $this->assertSame($booking->code(), $payable->reference);
    }

    public function test_booking_amount_due_for_odd_total(): void
    {
        $dp = Booking::factory()->awaitingDownPayment(17_500_001)->create();
        $settlement = Booking::factory()->awaitingSettlement(17_500_001)->create();

        $this->assertSame(8_750_000, $this->resolver()->forBooking($dp->id)->amountDue());
        $this->assertSame(8_750_001, $this->resolver()->forBooking($settlement->id)->amountDue());
    }

    public function test_disputed_booking_is_on_hold_and_not_payable(): void
    {
        $booking = Booking::factory()->disputed(BookingStatus::AwaitingSettlement)->create();

        $payable = $this->resolver()->forBooking($booking->id);

        $this->assertTrue($payable->onHold);
        $this->assertFalse($payable->isPayable());
        $this->assertNull($payable->amountDue());
    }

    public function test_unknown_booking_throws_model_not_found(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->resolver()->forBooking(PHP_INT_MAX);
    }

    public function test_quick_question_is_not_a_payable_consultation(): void
    {
        $quick = Consultation::factory()->quick()->create();

        $this->expectException(ModelNotFoundException::class);

        $this->resolver()->forConsultation($quick->id);
    }

    public function test_consultation_down_payment_due_when_awaiting_payment(): void
    {
        $consultation = Consultation::factory()->awaitingPayment()->create(['price' => 250_000, 'topic' => 'Renovasi dapur']);

        $payable = $this->resolver()->forConsultation($consultation->id);

        $this->assertSame(PaymentStage::DownPayment, $payable->dueStage);
        $this->assertSame(125_000, $payable->amountDue());
        $this->assertSame('Konsultasi: Renovasi dapur', $payable->title);
        $this->assertTrue($payable->isPayable());
    }

    public function test_consultation_settlement_due_only_after_completed_with_verified_dp(): void
    {
        $consultation = Consultation::factory()->completed()->create(['price' => 250_000]);
        $this->assertNull($this->resolver()->forConsultation($consultation->id)->dueStage);

        $dp = Payment::factory()->forConsultation($consultation)->verified()->create();
        $payable = $this->resolver()->forConsultation($consultation->id);
        $this->assertSame(PaymentStage::Settlement, $payable->dueStage);
        $this->assertSame(125_000, $payable->amountDue());

        Payment::factory()->forConsultation($consultation)->settlement()->verified()->create();
        $this->assertNull($this->resolver()->forConsultation($consultation->id)->dueStage);
        $this->assertTrue($dp->exists);
    }

    public function test_mark_stage_paid_dispatches_to_owner_contracts(): void
    {
        $dp = Payment::factory()->create();
        $this->resolver()->markStagePaid($dp);
        $this->assertSame(BookingStatus::InProgress, $dp->booking->fresh()->status);

        $booking = Booking::factory()->awaitingSettlement()->create();
        $settlement = Payment::factory()->forBooking($booking)->settlement()->create();
        $this->resolver()->markStagePaid($settlement);
        $this->assertSame(BookingStatus::AwaitingConfirmation, $booking->fresh()->status);

        $consultation = Consultation::factory()->awaitingPayment()->create();
        $consultationDp = Payment::factory()->forConsultation($consultation)->create();
        $this->resolver()->markStagePaid($consultationDp);
        $this->assertSame(ConsultationStatus::Active, $consultation->fresh()->status);
    }

    public function test_mark_stage_paid_for_consultation_settlement_changes_nothing(): void
    {
        $consultation = Consultation::factory()->completed()->create();
        $payment = Payment::factory()->forConsultation($consultation)->settlement()->create();

        $this->resolver()->markStagePaid($payment);

        $this->assertSame(ConsultationStatus::Completed, $consultation->fresh()->status);
    }

    public function test_initial_payout_status(): void
    {
        $booking = Booking::factory()->awaitingSettlement()->create();
        $consultation = Consultation::factory()->completed()->create();

        $projectSettlement = Payment::factory()->forBooking($booking)->settlement()->create();
        $projectDp = Payment::factory()->forBooking($booking)->create();
        $consultationDp = Payment::factory()->forConsultation($consultation)->create();
        $consultationSettlement = Payment::factory()->forConsultation($consultation)->settlement()->create();

        $this->assertSame(PayoutStatus::Held, $this->resolver()->initialPayoutStatus($projectSettlement));
        $this->assertSame(PayoutStatus::Pending, $this->resolver()->initialPayoutStatus($projectDp));
        $this->assertSame(PayoutStatus::Pending, $this->resolver()->initialPayoutStatus($consultationDp));
        $this->assertSame(PayoutStatus::Pending, $this->resolver()->initialPayoutStatus($consultationSettlement));
    }

    public function test_due_for_client_merges_both_sources(): void
    {
        $client = User::factory()->client()->create();
        $booking = Booking::factory()->forClient($client)->awaitingDownPayment()->create();
        Booking::factory()->forClient($client)->inProgress()->create();
        $awaiting = Consultation::factory()->forClient($client)->awaitingPayment()->create();
        $notSettled = Consultation::factory()->forClient($client)->completed()->create();
        $settleable = Consultation::factory()->forClient($client)->completed()->create();
        Payment::factory()->forConsultation($settleable)->verified()->create();
        Consultation::factory()->forClient($client)->active()->create();
        Consultation::factory()->awaitingPayment()->create();

        $due = collect($this->resolver()->dueForClient($client));

        $this->assertCount(3, $due);
        $this->assertSame(PaymentStage::DownPayment, $due->firstWhere(fn ($p) => $p->type === PayableType::Booking && $p->id === $booking->id)->dueStage);
        $this->assertSame(PaymentStage::DownPayment, $due->firstWhere(fn ($p) => $p->type === PayableType::Consultation && $p->id === $awaiting->id)->dueStage);
        $this->assertSame(PaymentStage::Settlement, $due->firstWhere(fn ($p) => $p->type === PayableType::Consultation && $p->id === $settleable->id)->dueStage);
        $this->assertNull($due->firstWhere(fn ($p) => $p->type === PayableType::Consultation && $p->id === $notSettled->id));
    }

    public function test_due_for_client_does_not_query_per_consultation(): void
    {
        $client = User::factory()->client()->create();
        Consultation::factory()->count(3)->forClient($client)->awaitingPayment()->create();

        DB::enableQueryLog();
        $this->resolver()->dueForClient($client);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(6, $queries);
    }

    public function test_payment_ledger_bound_and_reports_pending_submission(): void
    {
        $this->assertInstanceOf(PaymentQueryService::class, app(PaymentLedger::class));
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $ledger = app(PaymentLedger::class);

        $this->assertFalse($ledger->hasPendingSubmission(PayableType::Booking, $booking->id));

        $rejected = Payment::factory()->forBooking($booking)->rejected()->create();
        $this->assertFalse($ledger->hasPendingSubmission(PayableType::Booking, $booking->id));

        $submitted = Payment::factory()->forBooking($booking)->create();
        $this->assertTrue($ledger->hasPendingSubmission(PayableType::Booking, $booking->id));
        $this->assertFalse($ledger->hasPendingSubmission(PayableType::Consultation, $booking->id));
        $this->assertSame([$rejected->id, $submitted->id], $ledger->forSource(PayableType::Booking, $booking->id)->pluck('id')->all());
    }
}
