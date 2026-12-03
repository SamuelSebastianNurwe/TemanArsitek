<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Uji '.fake()->unique()->numerify('####'),
            'type' => fake()->randomElement(LocationType::cases()),
            'province' => 'Jawa Barat',
        ];
    }
}
