<?php

namespace App\Modules\Booking\Events;

use App\Modules\Booking\Models\Booking;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final class BookingRejected implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Booking $booking) {}
}
