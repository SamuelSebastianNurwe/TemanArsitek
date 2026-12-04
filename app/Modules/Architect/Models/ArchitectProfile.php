<?php

namespace App\Modules\Architect\Models;

use App\Modules\Architect\Database\Factories\ArchitectProfileFactory;
use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Policies\ArchitectProfilePolicy;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Engagement\Models\Review;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

#[UseFactory(ArchitectProfileFactory::class)]
#[UsePolicy(ArchitectProfilePolicy::class)]
class ArchitectProfile extends Model
{
    /** @use HasFactory<ArchitectProfileFactory> */
    use HasFactory;

    /**
     * Kolom wajib sebelum profil boleh diajukan: nama field form => label.
     *
     * @var array<string, string>
     */
    public const REQUIRED_FOR_SUBMISSION = [
        'name' => 'Nama lengkap',
        'photo' => 'Foto profil',
        'bio' => 'Bio',
        'specialization' => 'Keahlian',
        'location_id' => 'Kota/kabupaten domisili',
        'experience_years' => 'Pengalaman',
        'phone' => 'Nomor telepon',
    ];

    /**
     * photo_url, verification_status, dan submitted_at hanya diisi oleh service.
     *
     * @var list<string>
     */
    protected $fillable = [
        'bio',
        'specialization',
        'city',
        'location_id',
        'experience_years',
        'phone',
    ];

    protected $attributes = [
        'verification_status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verification_status' => VerificationStatus::class,
            'submitted_at' => 'datetime',
            'experience_years' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return HasMany<VerificationLog, $this>
     */
    public function verificationLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class, 'architect_id')->orderByDesc('decided_at')->orderByDesc('id');
    }

    /**
     * @return HasOne<VerificationLog, $this>
     */
    public function latestRejection(): HasOne
    {
        return $this->hasOne(VerificationLog::class, 'architect_id')
            ->ofMany(['decided_at' => 'max', 'id' => 'max'], function (Builder $query) {
                $query->where('decision', VerificationDecision::Rejected->value);
            });
    }

    /**
     * @return HasMany<Design, $this>
     */
    public function designs(): HasMany
    {
        return $this->hasMany(Design::class, 'architect_id');
    }

    /**
     * @return HasMany<Design, $this>
     */
    public function publishedDesigns(): HasMany
    {
        return $this->designs()->published()->latest('published_at')->latest('id');
    }

    /**
     * @return HasMany<ServicePackage, $this>
     */
    public function servicePackages(): HasMany
    {
        return $this->hasMany(ServicePackage::class, 'architect_id');
    }

    /**
     * @return HasMany<ServicePackage, $this>
     */
    public function activeServices(): HasMany
    {
        return $this->servicePackages()->active()->orderBy('type')->orderBy('price_min');
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'architect_id');
    }

    /**
     * @return HasMany<Portfolio, $this>
     */
    public function portfolios(): HasMany
    {
        return $this->hasMany(Portfolio::class, 'architect_id');
    }

    /**
     * @return HasMany<Portfolio, $this>
     */
    public function approvedPortfolios(): HasMany
    {
        return $this->portfolios()->approved()->latest('reviewed_at')->latest('id');
    }

    /**
     * @return HasOne<Portfolio, $this>
     */
    public function latestApprovedPortfolio(): HasOne
    {
        return $this->hasOne(Portfolio::class, 'architect_id')
            ->ofMany(['reviewed_at' => 'max', 'id' => 'max'], function (Builder $query) {
                $query->where('status', PortfolioStatus::Approved->value);
            });
    }

    /**
     * @param  Builder<ArchitectProfile>  $query
     */
    public function scopeVerified(Builder $query): void
    {
        $query->where('verification_status', VerificationStatus::Verified->value);
    }

    /**
     * Satu-satunya definisi "tampil di publik": terverifikasi dan akunnya aktif (CLAUDE.md §3.8).
     *
     * @param  Builder<ArchitectProfile>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('verification_status', VerificationStatus::Verified->value)
            ->whereHas('user', fn (Builder $user) => $user->where('status', UserStatus::Active->value));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->verification_status === VerificationStatus::Verified
            && $this->user->status === UserStatus::Active;
    }

    public function photoPublicUrl(): ?string
    {
        return $this->photo_url ? Storage::disk('public')->url($this->photo_url) : null;
    }
}
