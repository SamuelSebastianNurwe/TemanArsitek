<?php

namespace App\Modules\Auth\Policies;

use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Peran admin sudah dijamin middleware role:admin; di sini hanya aturan target.
     */
    public function changeStatus(User $admin, User $target): Response
    {
        return $target->hasRole(UserRole::Admin)
            ? Response::deny('Akun admin tidak bisa diubah statusnya.')
            : Response::allow();
    }
}
