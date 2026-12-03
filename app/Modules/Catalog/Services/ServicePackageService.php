<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class ServicePackageService
{
    /**
     * @param  array<string, mixed>  $data  type (enum), name, description, price_min, price_max, is_active
     *
     * @throws ValidationException jumlah paket mencapai batas
     */
    public function create(ArchitectProfile $owner, array $data): ServicePackage
    {
        $this->ensureBelowLimit($owner);

        $package = new ServicePackage($this->normalize($data));
        $package->forceFill(['architect_id' => $owner->id])->save();

        return $package;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ServicePackage $package, array $data): ServicePackage
    {
        $package->fill($this->normalize($data))->save();

        return $package;
    }

    public function delete(ServicePackage $package): void
    {
        $package->delete();
    }

    /**
     * @return Collection<int, ServicePackage>
     */
    public function listForOwner(ArchitectProfile $owner): Collection
    {
        return ServicePackage::query()
            ->where('architect_id', $owner->id)
            ->orderBy('type')
            ->orderBy('price_min')
            ->orderBy('id')
            ->get();
    }

    /**
     * Konsultasi berbayar memakai harga tetap.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        if (($data['type'] ?? null) === ServicePackageType::Consultation) {
            $data['price_max'] = null;
        }

        return $data;
    }

    /**
     * @throws ValidationException
     */
    private function ensureBelowLimit(ArchitectProfile $owner): void
    {
        $max = config('teman_arsitek.catalog.max_packages_per_architect');

        if (ServicePackage::query()->where('architect_id', $owner->id)->count() >= $max) {
            throw ValidationException::withMessages(['name' => "Maksimal {$max} paket per arsitek."]);
        }
    }
}
