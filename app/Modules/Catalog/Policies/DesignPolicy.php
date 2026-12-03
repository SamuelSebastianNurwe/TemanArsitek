<?php

namespace App\Modules\Catalog\Policies;

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use Illuminate\Auth\Access\Response;

class DesignPolicy
{
    public function view(User $user, Design $design): Response
    {
        return $this->authorizeOwner($user, $design);
    }

    public function update(User $user, Design $design): Response
    {
        return $this->authorizeOwner($user, $design);
    }

    public function delete(User $user, Design $design): Response
    {
        return $this->authorizeOwner($user, $design);
    }

    private function authorizeOwner(User $user, Design $design): Response
    {
        $profileId = $user->architectProfile?->id;

        return $profileId !== null && (int) $profileId === (int) $design->architect_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }
}
