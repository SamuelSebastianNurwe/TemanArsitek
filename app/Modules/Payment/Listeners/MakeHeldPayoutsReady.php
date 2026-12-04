<?php

namespace App\Modules\Payment\Listeners;

use App\Modules\Booking\Events\BookingCompleted;
use App\Modules\Payment\Services\PayoutService;

/**
 * Pesanan selesai: dana pelunasan yang ditahan menjadi siap disalurkan.
 */
class MakeHeldPayoutsReady
{
    public function __construct(private readonly PayoutService $payouts) {}

    public function handle(BookingCompleted $event): void
    {
        $this->payouts->makeHeldReadyForBooking($event->booking->id);
    }
}
