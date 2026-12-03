<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Database\Factories\ServicePackageFactory;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Policies\ServicePackagePolicy;
use App\Modules\Catalog\Support\Rupiah;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model untuk tabel `services` (P-05); dinamai ServicePackage agar tidak rancu dengan folder Services/.
 */
#[UseFactory(ServicePackageFactory::class)]
#[UsePolicy(ServicePackagePolicy::class)]
class ServicePackage extends Model
{
    /** @use HasFactory<ServicePackageFactory> */
    use HasFactory;

    protected $table = 'services';

    /**
     * architect_id hanya diisi oleh service.
     *
     * @var list<string>
     */
    protected $fillable = ['type', 'name', 'description', 'price_min', 'price_max', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ServicePackageType::class,
            'is_active' => 'boolean',
            'architect_id' => 'integer',
            'price_min' => 'integer',
            'price_max' => 'integer',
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
     * @param  Builder<ServicePackage>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function priceLabel(): string
    {
        if ($this->type === ServicePackageType::Consultation) {
            return Rupiah::format($this->price_min);
        }

        if ($this->price_max === null) {
            return 'Mulai dari '.Rupiah::format($this->price_min);
        }

        return Rupiah::range($this->price_min, $this->price_max);
    }
}
