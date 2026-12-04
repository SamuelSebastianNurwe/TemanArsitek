<?php

namespace App\Modules\Engagement\Contracts;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;

/**
 * Modul lain mendaftarkan implementasinya dengan
 * `$this->app->tag([Kelas::class], ReviewEligibilityCheck::TAG)`; satu check yang mengizinkan sudah cukup.
 */
interface ReviewEligibilityCheck
{
    public const TAG = 'engagement.review-eligibility';

    public function allows(User $client, ArchitectProfile $architect): bool;
}
