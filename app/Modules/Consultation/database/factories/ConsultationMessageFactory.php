<?php

namespace App\Modules\Consultation\Database\Factories;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Enums\MessageSenderRole;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Consultation\Models\ConsultationMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsultationMessage>
 */
class ConsultationMessageFactory extends Factory
{
    protected $model = ConsultationMessage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consultation_id' => Consultation::factory(),
            'sender_id' => fn (array $attributes) => Consultation::query()->find($attributes['consultation_id'])?->client_id,
            'sender_role' => MessageSenderRole::Client,
            'body' => fake('id_ID')->sentence(8),
        ];
    }

    public function fromArchitect(): static
    {
        return $this->state(fn () => [
            'sender_role' => MessageSenderRole::Architect,
            'sender_id' => fn (array $attributes) => Consultation::query()
                ->with('architectProfile')
                ->find($attributes['consultation_id'])
                ?->architectProfile
                ?->user_id,
        ]);
    }

    public function fromSystem(): static
    {
        return $this->state(fn () => [
            'sender_role' => MessageSenderRole::System,
            'sender_id' => null,
        ]);
    }

    public function fromUser(User $user): static
    {
        return $this->state(fn () => ['sender_id' => $user->id]);
    }
}
