<?php

namespace App\Modules\Booking\Events;

use App\Modules\Booking\Models\Booking;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Klien membatalkan pesanan atau menolak penawaran.
 */
final class BookingCancelled implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Booking $booking) {}
}
