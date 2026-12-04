<?php

namespace App\Modules\Booking\Support;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Engagement\Contracts\ReviewEligibilityCheck;

/**
 * Klien layak mengulas arsitek setelah pesanannya dengan arsitek itu selesai (P-18).
 */
class CompletedBookingReviewCheck implements ReviewEligibilityCheck
{
    public function allows(User $client, ArchitectProfile $architect): bool
    {
        return Booking::query()
            ->forClient($client)
            ->where('architect_id', $architect->id)
            ->withStatus(BookingStatus::Completed)
            ->exists();
    }
}
