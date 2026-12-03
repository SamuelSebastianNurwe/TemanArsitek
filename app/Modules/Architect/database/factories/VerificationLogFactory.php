<?php

namespace App\Modules\Architect\Database\Factories;

use App\Modules\Architect\Enums\VerificationDecision;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Models\VerificationLog;
use App\Modules\Auth\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VerificationLog>
 */
class VerificationLogFactory extends Factory
{
    protected $model = VerificationLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'architect_id' => ArchitectProfile::factory(),
            'admin_id' => User::factory()->admin(),
            'decision' => VerificationDecision::Approved,
            'reason' => null,
            'decided_at' => now(),
        ];
    }

    public function rejected(string $reason = 'Foto profil belum jelas.'): static
    {
        return $this->state(fn () => ['decision' => VerificationDecision::Rejected, 'reason' => $reason]);
    }
}
