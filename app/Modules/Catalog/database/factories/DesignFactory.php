<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\DesignImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Design>
 */
class DesignFactory extends Factory
{
    protected $model = Design::class;

    private const PRICE_SPREAD = 10_000_000;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $priceMin = fake()->numberBetween(5_000_000, 10_000_000);

        return [
            'architect_id' => ArchitectProfile::factory()->verified(),
            'category_id' => Category::factory(),
            'title' => 'Rumah '.fake('id_ID')->words(2, true),
            'description' => fake('id_ID')->paragraph(),
            'price_min' => $priceMin,
            'price_max' => $priceMin + self::PRICE_SPREAD,
            'status' => DesignStatus::Published,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => DesignStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function hidden(string $reason = 'Gambar memuat watermark situs lain.'): static
    {
        return $this->state(fn () => [
            'status' => DesignStatus::Hidden,
            'hidden_reason' => $reason,
            'hidden_at' => now(),
        ]);
    }

    public function withImages(int $count = 1): static
    {
        return $this->afterCreating(function (Design $design) use ($count) {
            for ($i = 0; $i < $count; $i++) {
                DesignImage::factory()->create([
                    'design_id' => $design->id,
                    'image_url' => "design-images/fake-{$i}.jpg",
                    'sort_order' => $i,
                ]);
            }
        });
    }
}
