<?php

namespace App\Modules\Portfolio\Database\Factories;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Models\PortfolioImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Untuk menghindari pembuatan arsitek/admin tambahan, kirim `architect_id` dan
 * `reviewed_by` secara eksplisit (atau berikan admin ke approved()/rejected()).
 *
 * @extends Factory<Portfolio>
 */
class PortfolioFactory extends Factory
{
    protected $model = Portfolio::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'architect_id' => ArchitectProfile::factory()->verified(),
            'title' => fake('id_ID')->words(3, true),
            'description' => fake('id_ID')->paragraph(),
            'building_type' => fake()->randomElement(BuildingType::cases()),
            'year' => fake()->numberBetween(2015, 2025),
            'location' => fake('id_ID')->city(),
            'status' => PortfolioStatus::Pending,
            'submitted_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => PortfolioStatus::Pending,
            'rejection_reason' => null,
            'reviewed_at' => null,
            'reviewed_by' => null,
        ]);
    }

    public function approved(User|int|null $reviewer = null): static
    {
        return $this->state(fn () => [
            'status' => PortfolioStatus::Approved,
            'rejection_reason' => null,
            'reviewed_at' => now(),
            'reviewed_by' => $reviewer ?? User::factory()->admin(),
        ]);
    }

    public function rejected(string $reason = 'Foto kurang jelas dan beberapa gambar buram.', User|int|null $reviewer = null): static
    {
        return $this->state(fn () => [
            'status' => PortfolioStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
            'reviewed_by' => $reviewer ?? User::factory()->admin(),
        ]);
    }

    public function withImages(int $count = 1): static
    {
        return $this->afterCreating(function (Portfolio $portfolio) use ($count) {
            for ($i = 0; $i < $count; $i++) {
                PortfolioImage::factory()->create([
                    'portfolio_id' => $portfolio->id,
                    'image_url' => "portfolio-images/fake-{$i}.jpg",
                    'sort_order' => $i,
                ]);
            }
        });
    }
}
