<?php

namespace Tests\Feature\Booking;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Contracts\BookingBilling;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Events\BookingCompleted;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingBillingService;
use App\Modules\Booking\Services\BookingResponseService;
use App\Modules\Payment\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingBillingTest extends TestCase
{
    use RefreshDatabase;

    private function billing(): BookingBilling
    {
        return app(BookingBilling::class);
    }

    public function test_contract_bound(): void
    {
        $this->assertInstanceOf(BookingBillingService::class, $this->billing());
        $this->assertSame($this->billing(), app(BookingBilling::class));
    }

    public function test_mark_down_payment_paid_moves_to_in_progress(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();

        $paid = $this->billing()->markDownPaymentPaid($booking->id);

        $this->assertSame(BookingStatus::InProgress, $paid->status);
        $this->assertNotNull($paid->fresh()->started_at);
    }

    public function test_mark_down_payment_paid_twice_fails(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        $this->billing()->markDownPaymentPaid($booking->id);

        try {
            $this->billing()->markDownPaymentPaid($booking->id);
            $this->fail('Seharusnya gagal.');
        } catch (ValidationException $exception) {
            $this->assertSame('Pesanan ini tidak sedang menunggu DP.', $exception->errors()['status'][0]);
        }
    }

    public function test_mark_settlement_paid_awaits_confirmation_without_completing(): void
    {
        Event::fake([BookingCompleted::class]);
        $booking = Booking::factory()->awaitingSettlement()->create();

        $paid = $this->billing()->markSettlementPaid($booking->id);

        $this->assertSame(BookingStatus::AwaitingConfirmation, $paid->status);
        $this->assertNotNull($paid->fresh()->settlement_paid_at);
        Event::assertDispatchedTimes(BookingCompleted::class, 0);
    }

    public function test_mark_settlement_paid_from_disputed_fails(): void
    {
        $booking = Booking::factory()->disputed(BookingStatus::AwaitingSettlement)->create();

        try {
            $this->billing()->markSettlementPaid($booking->id);
            $this->fail('Seharusnya gagal.');
        } catch (ValidationException $exception) {
            $this->assertSame('Pesanan ini tidak sedang menunggu pelunasan.', $exception->errors()['status'][0]);
        }

        $this->assertSame(BookingStatus::Disputed, $booking->fresh()->status);
    }

    public function test_is_on_hold(): void
    {
        $disputed = Booking::factory()->disputed()->create();
        $running = Booking::factory()->inProgress()->create();

        $this->assertTrue($this->billing()->isOnHold($disputed->id));
        $this->assertFalse($this->billing()->isOnHold($running->id));
        $this->assertFalse($this->billing()->isOnHold(PHP_INT_MAX));
    }

    public function test_due_for_client_only_awaiting_payment_statuses(): void
    {
        $client = User::factory()->client()->create();
        $dp = Booking::factory()->forClient($client)->awaitingDownPayment()->create();
        $settlement = Booking::factory()->forClient($client)->awaitingSettlement()->create();
        Booking::factory()->forClient($client)->inProgress()->create();
        Booking::factory()->forClient($client)->offered()->create();
        Booking::factory()->forClient($client)->completed()->create();
        Booking::factory()->awaitingDownPayment()->create();

        $due = $this->billing()->dueForClient($client);

        $this->assertSame([$dp->id, $settlement->id], $due->pluck('id')->all());
        $this->assertTrue($due->every(fn (Booking $booking) => $booking->relationLoaded('architectProfile')));
    }

    public function test_cancel_blocked_while_down_payment_submitted(): void
    {
        $booking = Booking::factory()->awaitingDownPayment()->create();
        Payment::factory()->forBooking($booking)->create();
        $client = $booking->client;

        try {
            app(BookingResponseService::class)->cancel($booking, $client, 'Ingin membatalkan.');
            $this->fail('Seharusnya gagal.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(BookingStatus::AwaitingDownPayment, $booking->fresh()->status);
    }
}
