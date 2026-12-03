<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Database\Factories\LocationFactory;
use App\Modules\Catalog\Enums\LocationType;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(LocationFactory::class)]
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'type', 'province'];

    protected function casts(): array
    {
        return ['type' => LocationType::class];
    }

    /**
     * Label tampilan, mis. "Kota Bandung" (nama kota dan kabupaten bisa sama).
     */
    public function label(): string
    {
        return "{$this->type->label()} {$this->name}";
    }

    /**
     * @return HasMany<ArchitectProfile, $this>
     */
    public function architectProfiles(): HasMany
    {
        return $this->hasMany(ArchitectProfile::class, 'location_id');
    }

    /**
     * Provinsi utama lebih dulu, lalu provinsi, tipe, dan nama.
     *
     * @param  Builder<Location>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByRaw('province = ? desc', [config('teman_arsitek.catalog.primary_province')])
            ->orderBy('province')
            ->orderByRaw('type = ? desc', [LocationType::City->value])
            ->orderBy('name');
    }
}
