<?php

namespace App\Modules\Consultation\Database\Factories;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Consultation\Enums\ConsultationStatus;
use App\Modules\Consultation\Enums\ConsultationType;
use App\Modules\Consultation\Enums\QuickTopic;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bawaan: konsultasi berbayar berstatus requested, dengan paket konsultasi milik arsitek yang sama.
 *
 * @extends Factory<Consultation>
 */
class ConsultationFactory extends Factory
{
    protected $model = Consultation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ConsultationType::Paid,
            'status' => ConsultationStatus::Requested,
            'client_id' => User::factory()->client(),
            'architect_id' => ArchitectProfile::factory()->verified(),
            'service_id' => fn (array $attributes) => ServicePackage::factory()
                ->consultation()
                ->create(['architect_id' => $attributes['architect_id']])
                ->id,
            'package_name' => fn (array $attributes) => ServicePackage::query()->find($attributes['service_id'])?->name,
            'price' => fn (array $attributes) => ServicePackage::query()->find($attributes['service_id'])?->price_min,
            'topic' => 'Konsultasi renovasi rumah',
        ];
    }

    public function quick(QuickTopic $topic = QuickTopic::Cost): static
    {
        return $this->state(fn () => [
            'type' => ConsultationType::Quick,
            'status' => ConsultationStatus::Answered,
            'service_id' => null,
            'package_name' => null,
            'price' => null,
            'topic' => $topic->label(),
            'quick_topic' => $topic,
        ]);
    }

    public function awaitingPayment(): static
    {
        return $this->state(fn () => [
            'status' => ConsultationStatus::AwaitingPayment,
            'responded_at' => now(),
        ]);
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => ConsultationStatus::Active,
            'responded_at' => now(),
            'paid_at' => now(),
            'started_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => ConsultationStatus::Completed,
            'responded_at' => now(),
            'paid_at' => now(),
            'started_at' => now(),
            'completed_at' => now(),
        ]);
    }

    public function rejected(string $reason = 'Jadwal saya penuh bulan ini.'): static
    {
        return $this->state(fn () => [
            'status' => ConsultationStatus::Rejected,
            'rejection_reason' => $reason,
            'responded_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => ConsultationStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }

    public function forClient(User $client): static
    {
        return $this->state(fn () => ['client_id' => $client->id]);
    }

    public function forArchitect(ArchitectProfile $profile): static
    {
        return $this->state(fn () => ['architect_id' => $profile->id]);
    }
}
