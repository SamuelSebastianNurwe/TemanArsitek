<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Enums\ServicePackageType;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePackage>
 */
class ServicePackageFactory extends Factory
{
    protected $model = ServicePackage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'architect_id' => ArchitectProfile::factory()->verified(),
            'type' => ServicePackageType::Project,
            'name' => 'Paket '.fake('id_ID')->words(2, true),
            'description' => fake('id_ID')->sentence(),
            'price_min' => 5_000_000,
            'price_max' => null,
            'is_active' => true,
        ];
    }

    public function consultation(int $price = 250_000): static
    {
        return $this->state(fn () => [
            'type' => ServicePackageType::Consultation,
            'price_min' => $price,
            'price_max' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function range(int $min, int $max): static
    {
        return $this->state(fn () => ['price_min' => $min, 'price_max' => $max]);
    }
}
