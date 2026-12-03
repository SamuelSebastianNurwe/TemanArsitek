<?php

namespace App\Modules\Auth\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Database\Factories\UserFactory;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Policies\UserPolicy;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[UseFactory(UserFactory::class)]
#[UsePolicy(UserPolicy::class)]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'skills' => 'array',
            'hourly_rate' => 'decimal:2',
        ];
    }

    /**
     * Selalu ada untuk akun arsitek (dibuat saat registrasi).
     *
     * @return HasOne<ArchitectProfile, $this>
     */
    public function architectProfile(): HasOne
    {
        return $this->hasOne(ArchitectProfile::class);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
