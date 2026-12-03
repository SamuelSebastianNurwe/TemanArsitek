<?php

namespace App\Modules\Architect\Database\Factories;

use App\Modules\Architect\Enums\VerificationStatus;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\Location;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * User dibuat dengan peran arsitek tanpa memanggil UserFactory::architect(),
 * karena state itu sudah membuat profil draft sendiri (user_id unik).
 *
 * @extends Factory<ArchitectProfile>
 */
class ArchitectProfileFactory extends Factory
{
    protected $model = ArchitectProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => UserRole::Architect]),
            'verification_status' => VerificationStatus::Draft,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'bio' => null,
            'specialization' => null,
            'city' => null,
            'location_id' => null,
            'experience_years' => null,
            'phone' => null,
            'photo_url' => null,
            'verification_status' => VerificationStatus::Draft,
            'submitted_at' => null,
        ]);
    }

    public function complete(): static
    {
        return $this->state(fn () => [
            'bio' => fake('id_ID')->paragraph(),
            'specialization' => fake()->randomElement(['Rumah modern tropis', 'Rumah kos & hunian sewa', 'Interior minimalis']),
            'city' => fake('id_ID')->city(),
            'location_id' => Location::factory(),
            'experience_years' => fake()->numberBetween(1, 20),
            'phone' => '0812'.fake()->numerify('########'),
            'photo_url' => 'architect-photos/fake.jpg',
        ]);
    }

    public function pending(): static
    {
        return $this->complete()->state(fn () => [
            'verification_status' => VerificationStatus::Pending,
            'submitted_at' => now(),
        ]);
    }

    public function verified(): static
    {
        return $this->complete()->state(fn () => [
            'verification_status' => VerificationStatus::Verified,
            'submitted_at' => now()->subDays(3),
        ]);
    }

    public function rejected(): static
    {
        return $this->complete()->state(fn () => [
            'verification_status' => VerificationStatus::Rejected,
            'submitted_at' => now()->subDays(3),
        ]);
    }
}
