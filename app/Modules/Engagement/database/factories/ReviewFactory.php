<?php

namespace App\Modules\Engagement\Database\Factories;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Engagement\Enums\ReviewStatus;
use App\Modules\Engagement\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bawaan: ulasan tampil dari klien baru untuk arsitek terverifikasi.
 *
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => User::factory()->client(),
            'architect_id' => ArchitectProfile::factory()->verified(),
            'rating' => 5,
            'comment' => 'Arsitek sangat responsif dan memberi masukan yang jelas.',
            'status' => ReviewStatus::Published,
        ];
    }

    public function forClient(User $client): static
    {
        return $this->state(fn () => ['client_id' => $client->id]);
    }

    public function forArchitect(ArchitectProfile $architect): static
    {
        return $this->state(fn () => ['architect_id' => $architect->id]);
    }

    public function rated(int $rating): static
    {
        return $this->state(fn () => ['rating' => $rating]);
    }

    public function hidden(string $reason = 'Mengandung kata kasar.'): static
    {
        return $this->state(fn () => [
            'status' => ReviewStatus::Hidden,
            'hidden_reason' => $reason,
            'hidden_at' => now(),
        ]);
    }
}
