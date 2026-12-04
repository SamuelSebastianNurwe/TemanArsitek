<?php

namespace App\Modules\Booking\Events;

use App\Modules\Booking\Models\Booking;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Arsitek menerima pesanan dengan mengirim penawaran.
 */
final class BookingAccepted implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Booking $booking) {}
}
