<?php

namespace App\Modules\ProjectProgress\Policies;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Auth\Access\Response;

class ProjectProgressPolicy
{
    /**
     * Hanya arsitek pemilik pesanan yang boleh memperbarui progres.
     */
    public function post(User $user, Booking $booking): Response
    {
        $profileId = $user->architectProfile?->id;

        return $profileId !== null && $booking->architect_id === $profileId ? Response::allow() : $this->denied();
    }

    /**
     * Lampiran boleh dilihat klien dan arsitek pesanan serta admin.
     */
    public function viewAttachment(User $user, ProjectProgress $progress): Response
    {
        $allowed = $user->hasRole(UserRole::Admin) || $progress->booking->isParticipant($user);

        return $allowed ? Response::allow() : $this->denied();
    }

    private function denied(): Response
    {
        return Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }
}
