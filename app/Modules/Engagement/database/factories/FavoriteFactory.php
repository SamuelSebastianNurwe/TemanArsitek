<?php

namespace App\Modules\Engagement\Database\Factories;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Design;
use App\Modules\Engagement\Models\Favorite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bawaan: favorit desain milik klien baru.
 *
 * @extends Factory<Favorite>
 */
class FavoriteFactory extends Factory
{
    protected $model = Favorite::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->client(),
            'design_id' => Design::factory(),
            'architect_id' => null,
        ];
    }

    public function forClient(User $client): static
    {
        return $this->state(fn () => ['user_id' => $client->id]);
    }

    public function forDesign(Design $design): static
    {
        return $this->state(fn () => ['design_id' => $design->id, 'architect_id' => null]);
    }

    public function forArchitect(ArchitectProfile $architect): static
    {
        return $this->state(fn () => ['design_id' => null, 'architect_id' => $architect->id]);
    }
}
