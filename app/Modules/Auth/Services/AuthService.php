<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Exceptions\AccountInactiveException;
use App\Modules\Auth\Exceptions\InvalidCredentialsException;
use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // di-hash oleh cast "hashed"
            ]);
            $user->forceFill([
                'role' => UserRole::from($data['role']),
                'status' => UserStatus::Active,
            ])->save();

            if ($user->role === UserRole::Architect) {
                $user->architectProfile()->create();
            }

            return $user;
        });
    }

    /**
     * @throws InvalidCredentialsException
     * @throws AccountInactiveException
     */
    public function attemptLogin(string $email, string $password): User
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        if (! $user->isActive()) {
            throw new AccountInactiveException;
        }

        return $user;
    }

    public function issueApiToken(User $user): string
    {
        $plainToken = bin2hex(random_bytes(40));

        $user->forceFill(['api_token' => hash('sha256', $plainToken)])->save();

        return $plainToken;
    }

    public function revokeApiToken(User $user): void
    {
        $user->forceFill(['api_token' => null])->save();
    }

    public function findUserByApiToken(string $plainToken): ?User
    {
        return User::where('api_token', hash('sha256', $plainToken))->first();
    }
}
