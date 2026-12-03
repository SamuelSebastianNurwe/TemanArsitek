<?php

namespace App\Modules\Architect\Policies;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use Illuminate\Auth\Access\Response;

class ArchitectProfilePolicy
{
    public function update(User $user, ArchitectProfile $profile): Response
    {
        if (! $this->owns($user, $profile)) {
            return Response::deny('Anda tidak memiliki akses ke fitur ini.');
        }

        return $profile->verification_status->canBeEditedByOwner()
            ? Response::allow()
            : Response::deny('Profil sedang ditinjau admin dan belum bisa diubah.');
    }

    public function submit(User $user, ArchitectProfile $profile): bool
    {
        return $this->owns($user, $profile);
    }

    private function owns(User $user, ArchitectProfile $profile): bool
    {
        return $profile->user_id === $user->id;
    }
}
