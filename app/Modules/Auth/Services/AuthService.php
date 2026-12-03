<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Exceptions\AccountInactiveException;
use App\Modules\Auth\Exceptions\InvalidCredentialsException;
use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    private static ?string $dummyHash = null;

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

        // Email tak dikenal tetap menjalankan Hash::check agar waktu respons tidak membocorkan keberadaan akun.
        $hash = $user?->password ?? self::dummyHash();

        if (! Hash::check($password, $hash) || ! $user) {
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

    private static function dummyHash(): string
    {
        return self::$dummyHash ??= Hash::make(Str::random(32));
    }
}
