<?php

namespace App\Modules\Booking\Events;

use App\Modules\Booking\Models\Booking;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Klien mengonfirmasi hasil pekerjaan setelah pelunasan terverifikasi.
 */
final class BookingCompleted implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Booking $booking) {}
}
