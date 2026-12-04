<?php

namespace App\Modules\Payment\Listeners;

use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Payment\Services\PayoutService;

/**
 * Pesanan dibatalkan: dana yang ditahan atau belum disalurkan dibatalkan.
 */
class CancelUnreleasedPayouts
{
    public function __construct(private readonly PayoutService $payouts) {}

    public function handle(BookingCancelled $event): void
    {
        $this->payouts->cancelUnreleasedForBooking(
            $event->booking->id,
            'Pesanan dibatalkan: '.$event->booking->cancellation_reason,
        );
    }
}
