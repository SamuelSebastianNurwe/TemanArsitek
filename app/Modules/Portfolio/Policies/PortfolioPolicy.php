<?php

namespace App\Modules\Portfolio\Policies;

use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Auth\Access\Response;

class PortfolioPolicy
{
    public function view(User $user, Portfolio $portfolio): Response
    {
        return $this->authorizeOwner($user, $portfolio);
    }

    public function update(User $user, Portfolio $portfolio): Response
    {
        return $this->authorizeOwner($user, $portfolio);
    }

    public function delete(User $user, Portfolio $portfolio): Response
    {
        return $this->authorizeOwner($user, $portfolio);
    }

    private function authorizeOwner(User $user, Portfolio $portfolio): Response
    {
        $profileId = $user->architectProfile?->id;

        return $profileId !== null && $profileId === $portfolio->architect_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki akses ke fitur ini.');
    }
}
