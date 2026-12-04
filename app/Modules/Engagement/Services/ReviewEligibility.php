<?php

namespace App\Modules\Engagement\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Engagement\Contracts\ReviewEligibilityCheck;
use App\Modules\Engagement\Models\Review;
use App\Modules\Shared\Enums\UserRole;

class ReviewEligibility
{
    public function canWrite(User $user, ArchitectProfile $architect): bool
    {
        if (! $user->hasRole(UserRole::Client) || ! $architect->loadMissing('user')->isPubliclyVisible()) {
            return false;
        }

        return $this->hasReview($user, $architect) || $this->anyCheckAllows($user, $architect);
    }

    public function denyMessage(): string
    {
        return 'Ulasan hanya bisa diberikan setelah Anda menyelesaikan konsultasi berbayar atau pesanan dengan arsitek ini.';
    }

    private function hasReview(User $user, ArchitectProfile $architect): bool
    {
        return Review::query()->where('client_id', $user->id)->where('architect_id', $architect->id)->exists();
    }

    private function anyCheckAllows(User $user, ArchitectProfile $architect): bool
    {
        foreach (app()->tagged(ReviewEligibilityCheck::TAG) as $check) {
            if ($check->allows($user, $architect)) {
                return true;
            }
        }

        return false;
    }
}
