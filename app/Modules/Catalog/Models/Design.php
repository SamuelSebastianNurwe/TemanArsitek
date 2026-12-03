<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Factories\DesignFactory;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Policies\DesignPolicy;
use App\Modules\Catalog\Support\Rupiah;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseFactory(DesignFactory::class)]
#[UsePolicy(DesignPolicy::class)]
class Design extends Model
{
    /** @use HasFactory<DesignFactory> */
    use HasFactory;

    /**
     * architect_id, status, published_at, hidden_reason, hidden_at, dan hidden_by
     * hanya diisi oleh service.
     *
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'title',
        'description',
        'price_min',
        'price_max',
        'building_area',
        'land_area',
        'floors',
        'bedrooms',
        'bathrooms',
    ];

    protected $attributes = [
        'status' => DesignStatus::Draft->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DesignStatus::class,
            'architect_id' => 'integer',
            'category_id' => 'integer',
            'price_min' => 'integer',
            'price_max' => 'integer',
            'building_area' => 'integer',
            'land_area' => 'integer',
            'floors' => 'integer',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'published_at' => 'datetime',
            'hidden_at' => 'datetime',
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
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<DesignImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(DesignImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<DesignImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(DesignImage::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }

    /**
     * @param  Builder<Design>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', DesignStatus::Published->value);
    }

    /**
     * @param  Builder<Design>  $query
     */
    public function scopeWithStatus(Builder $query, DesignStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * Tampil publik: terbit dan arsiteknya publiclyVisible() (CLAUDE.md §3.8).
     *
     * @param  Builder<Design>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->published()
            ->whereHas('architectProfile', fn (Builder $profile) => $profile->publiclyVisible());
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === DesignStatus::Published
            && ArchitectProfile::query()->publiclyVisible()->whereKey($this->architect_id)->exists();
    }

    public function coverUrl(): ?string
    {
        return $this->coverImage?->publicUrl();
    }

    public function priceLabel(): string
    {
        return Rupiah::range($this->price_min, $this->price_max);
    }

    public function startingPriceLabel(): string
    {
        return 'Mulai dari '.Rupiah::format($this->price_min);
    }
}
