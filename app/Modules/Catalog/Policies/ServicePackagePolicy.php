<?php

namespace App\Modules\Catalog\Policies;

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Auth\Access\Response;

class ServicePackagePolicy
{
    public function view(User $user, ServicePackage $package): Response
    {
        return $this->authorizeOwner($user, $package);
    }

    public function update(User $user, ServicePackage $package): Response
    {
        return $this->authorizeOwner($user, $package);
    }

    public function delete(User $user, ServicePackage $package): Response
    {
        return $this->authorizeOwner($user, $package);
    }

    private function authorizeOwner(User $user, ServicePackage $package): Response
    {
        $profileId = $user->architectProfile?->id;

        return $profileId !== null && (int) $profileId === (int) $package->architect_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }
}
