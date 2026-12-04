<?php

namespace App\Modules\ProjectProgress\Database\Factories;

use App\Modules\Booking\Models\Booking;
use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bawaan: pembaruan tanpa lampiran untuk pesanan yang sedang dikerjakan.
 *
 * @extends Factory<ProjectProgress>
 */
class ProjectProgressFactory extends Factory
{
    protected $model = ProjectProgress::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->inProgress(),
            'author_id' => null,
            'title' => fake('id_ID')->sentence(3),
            'description' => fake('id_ID')->paragraph(),
            'percent' => fake()->numberBetween(0, 100),
            'attachments' => null,
        ];
    }
}
