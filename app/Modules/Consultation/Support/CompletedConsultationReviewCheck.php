<?php

namespace App\Modules\Consultation\Support;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Engagement\Contracts\ReviewEligibilityCheck;

/**
 * Klien layak mengulas arsitek setelah menyelesaikan konsultasi berbayar dengannya (P-13).
 */
class CompletedConsultationReviewCheck implements ReviewEligibilityCheck
{
    public function allows(User $client, ArchitectProfile $architect): bool
    {
        return Consultation::query()
            ->paid()
            ->forClient($client)
            ->where('architect_id', $architect->id)
            ->where('status', ConsultationStatus::Completed)
            ->exists();
    }
}
