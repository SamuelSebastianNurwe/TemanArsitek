<?php

namespace App\Modules\Payment\Database\Factories;

use App\Modules\Auth\Models\User;
use App\Modules\Payment\Enums\PayoutStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Payout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bawaan: penyaluran berstatus pending dari pembayaran terverifikasi.
 *
 * @extends Factory<Payout>
 */
class PayoutFactory extends Factory
{
    protected $model = Payout::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory()->verified(),
            'architect_id' => fn (array $attributes) => Payment::query()->findOrFail($attributes['payment_id'])->architect_id,
            'amount' => fn (array $attributes) => Payment::query()->findOrFail($attributes['payment_id'])->amount,
            'status' => PayoutStatus::Pending,
            'ready_at' => now(),
        ];
    }

    public function held(): static
    {
        return $this->state(fn () => ['status' => PayoutStatus::Held, 'ready_at' => null]);
    }

    public function released(): static
    {
        return $this->state(fn () => [
            'status' => PayoutStatus::Released,
            'transfer_reference' => 'TRX-'.fake()->numerify('########'),
            'released_at' => now(),
            'released_by' => User::factory()->admin(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => PayoutStatus::Cancelled,
            'note' => 'Dibatalkan oleh admin.',
            'cancelled_at' => now(),
        ]);
    }
}
