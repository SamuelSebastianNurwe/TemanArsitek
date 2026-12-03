<?php

namespace App\Modules\Portfolio\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Database\Factories\PortfolioFactory;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Policies\PortfolioPolicy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseFactory(PortfolioFactory::class)]
#[UsePolicy(PortfolioPolicy::class)]
class Portfolio extends Model
{
    /** @use HasFactory<PortfolioFactory> */
    use HasFactory;

    /**
     * architect_id, status, rejection_reason, submitted_at, reviewed_at, dan reviewed_by
     * hanya diisi oleh service.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'building_type',
        'year',
        'location',
    ];

    protected $attributes = [
        'status' => PortfolioStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PortfolioStatus::class,
            'building_type' => BuildingType::class,
            'architect_id' => 'integer',
            'year' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ArchitectProfile, $this>
     */
    public function architectProfile(): BelongsTo
    {
        return $this->belongsTo(ArchitectProfile::class, 'architect_id');
    }

    /**
     * @return HasMany<PortfolioImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PortfolioImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<PortfolioImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(PortfolioImage::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<Portfolio>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', PortfolioStatus::Approved->value);
    }

    /**
     * @param  Builder<Portfolio>  $query
     */
    public function scopeWithStatus(Builder $query, PortfolioStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * Tampil publik: disetujui dan arsiteknya publiclyVisible() (CLAUDE.md §3.8).
     *
     * @param  Builder<Portfolio>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->approved()
            ->whereHas('architectProfile', fn (Builder $profile) => $profile->publiclyVisible());
    }

    public function coverUrl(): ?string
    {
        return $this->coverImage?->publicUrl();
    }
}
