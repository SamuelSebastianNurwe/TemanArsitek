<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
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
        'role',
        'phone',
        'address',
        'skills',
        'portfolio',
        'hourly_rate',
        'experience_years',
        'certifications',
        'bio',
        'api_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'skills' => 'array',
            'hourly_rate' => 'decimal:2',
        ];
    }

    /**
     * Generate and set an API token for the user and return the plain token.
     */
    public function generateApiToken(): string
    {
        // store a hashed token in DB, return the plain token to the client
        $plain = bin2hex(random_bytes(40));
        $this->api_token = hash('sha256', $plain);
        $this->save();
        return $plain;
    }

    /**
     * Remove API token (logout)
     */
    public function revokeApiToken(): void
    {
        $this->api_token = null;
        $this->save();
    }
}
