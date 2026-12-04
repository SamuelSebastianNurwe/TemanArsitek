<?php

namespace Tests\Feature\Payment;

use App\Modules\Booking\Models\Booking;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class PaymentSchemaTest extends TestCase
{
    use RefreshDatabase;

    private const PAYMENTS_MIGRATION = 'app/Modules/Payment/database/migrations/2026_12_04_200001_create_payments_table.php';

    private const PAYOUTS_MIGRATION = 'app/Modules/Payment/database/migrations/2026_12_04_200002_create_payouts_table.php';

    public function test_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('payments', [
            'id', 'booking_id', 'consultation_id', 'client_id', 'architect_id', 'stage', 'amount', 'status',
            'sender_bank', 'sender_account_name', 'transferred_on', 'proof_path', 'proof_original_name',
            'proof_mime', 'rejection_reason', 'reviewed_at', 'reviewed_by', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('payouts', [
            'id', 'payment_id', 'architect_id', 'amount', 'status', 'transfer_reference', 'note',
            'ready_at', 'released_at', 'cancelled_at', 'released_by', 'created_at', 'updated_at',
        ]));
    }

    public function test_factory_defaults_copy_ownership_and_amount_from_booking(): void
    {
        $booking = Booking::factory()->awaitingDownPayment(17_500_001)->create();

        $payment = Payment::factory()->forBooking($booking)->create()->fresh();

        $this->assertSame($booking->client_id, $payment->client_id);
        $this->assertSame($booking->architect_id, $payment->architect_id);
        $this->assertSame(PaymentStage::DownPayment, $payment->stage);
        $this->assertSame(PaymentStatus::Submitted, $payment->status);
        $this->assertSame(8_750_000, $payment->amount);
        $this->assertSame($booking->client->name, $payment->sender_account_name);
    }

    public function test_factory_states(): void
    {
        $booking = Booking::factory()->awaitingSettlement(17_500_001)->create();

        $settlement = Payment::factory()->forBooking($booking)->settlement()->create();
        $this->assertSame(8_750_001, $settlement->amount);
        $this->assertSame(PaymentStage::Settlement, $settlement->stage);

        $verified = Payment::factory()->verified()->create();
        $this->assertSame(PaymentStatus::Verified, $verified->status);
        $this->assertNotNull($verified->reviewed_at);
        $this->assertNotNull($verified->reviewed_by);

        $rejected = Payment::factory()->rejected()->create();
        $this->assertSame(PaymentStatus::Rejected, $rejected->status);
        $this->assertSame('Nominal pada bukti tidak sesuai tagihan.', $rejected->rejection_reason);
    }

    public function test_payout_factory_states(): void
    {
        $this->assertSame(PayoutStatus::Pending, Payout::factory()->create()->status);
        $this->assertSame(PayoutStatus::Held, Payout::factory()->held()->create()->status);
        $this->assertNotNull(Payout::factory()->released()->create()->released_at);
        $this->assertNotNull(Payout::factory()->cancelled()->create()->cancelled_at);

        $payout = Payout::factory()->create();
        $this->assertSame($payout->payment->architect_id, $payout->architect_id);
        $this->assertSame($payout->payment->amount, $payout->amount);
    }

    public function test_one_payout_per_payment(): void
    {
        $payment = Payment::factory()->verified()->create();
        Payout::factory()->create(['payment_id' => $payment->id]);

        $this->expectException(QueryException::class);

        Payout::factory()->create(['payment_id' => $payment->id]);
    }

    public function test_booking_with_payments_cannot_be_deleted(): void
    {
        $payment = Payment::factory()->create();

        try {
            $payment->booking->delete();
            $this->fail('Pesanan yang punya pembayaran tidak boleh terhapus.');
        } catch (QueryException) {
            $this->assertDatabaseHas('payments', ['id' => $payment->id]);
        }
    }

    public function test_payable_type_and_reference(): void
    {
        $bookingPayment = (new Payment)->forceFill(['booking_id' => 12, 'consultation_id' => null]);

        $this->assertSame(PayableType::Booking, $bookingPayment->payableType());
        $this->assertSame(12, $bookingPayment->sourceId());
        $this->assertSame('PSN-000012', $bookingPayment->reference());

        $consultationPayment = (new Payment)->forceFill(['booking_id' => null, 'consultation_id' => 45]);

        $this->assertSame(PayableType::Consultation, $consultationPayment->payableType());
        $this->assertSame(45, $consultationPayment->sourceId());
        $this->assertSame('KSL-000045', $consultationPayment->reference());
    }

    public function test_payable_type_throws_when_both_or_none_set(): void
    {
        $both = (new Payment)->forceFill(['booking_id' => 1, 'consultation_id' => 2]);
        $none = (new Payment)->forceFill(['booking_id' => null, 'consultation_id' => null]);

        foreach ([$both, $none] as $payment) {
            try {
                $payment->payableType();
                $this->fail('Pembayaran harus punya tepat satu sumber.');
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_scopes(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $dp = Payment::factory()->forBooking($booking)->create();
        $settled = Payment::factory()->forBooking($booking)->settlement()->verified()->create();
        $consultation = Payment::factory()->forConsultation(Consultation::factory()->awaitingPayment()->create())->create();

        $this->assertEqualsCanonicalizing(
            [$dp->id, $settled->id],
            Payment::forSource(PayableType::Booking, $booking->id)->pluck('id')->all(),
        );
        $this->assertSame([$consultation->id], Payment::forSource(PayableType::Consultation, $consultation->consultation_id)->pluck('id')->all());
        $this->assertSame([$settled->id], Payment::withStatus(PaymentStatus::Verified)->pluck('id')->all());
        $this->assertSame([$settled->id], Payment::stage(PaymentStage::Settlement)->pluck('id')->all());
    }

    public function test_consultation_down_payment_uses_payment_split(): void
    {
        $this->assertSame(125_000, Consultation::factory()->make(['price' => 250_001])->downPayment());
        $this->assertNull(Consultation::factory()->make(['price' => null])->downPayment());

        config(['teman_arsitek.payment.down_payment_percent' => 30]);

        $this->assertSame(75_000, Consultation::factory()->make(['price' => 250_000])->downPayment());
    }

    public function test_deleting_client_with_paid_consultation_payment_fails(): void
    {
        $payment = Payment::factory()->forConsultation(Consultation::factory()->awaitingPayment()->create())->create();

        $this->expectException(QueryException::class);

        $payment->client->delete();
    }

    public function test_migrations_are_reversible(): void
    {
        $payments = require base_path(self::PAYMENTS_MIGRATION);
        $payouts = require base_path(self::PAYOUTS_MIGRATION);

        $payouts->down();
        $payments->down();
        $this->assertFalse(Schema::hasTable('payouts'));
        $this->assertFalse(Schema::hasTable('payments'));

        $payments->up();
        $payouts->up();
        $this->assertTrue(Schema::hasTable('payments'));
        $this->assertTrue(Schema::hasTable('payouts'));
    }
}
