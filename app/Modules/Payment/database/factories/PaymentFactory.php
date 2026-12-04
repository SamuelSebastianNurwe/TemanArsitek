<?php

namespace App\Modules\Payment\Database\Factories;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Consultation\Models\Consultation;
use App\Modules\Payment\Enums\PaymentStage;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Support\PaymentSplit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bawaan: bukti DP berstatus submitted untuk pesanan yang menunggu DP; pemilik dan nominal disalin dari sumbernya.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->awaitingDownPayment(),
            'consultation_id' => null,
            'client_id' => fn (array $attributes) => $this->source($attributes)->client_id,
            'architect_id' => fn (array $attributes) => $this->source($attributes)->architect_id,
            'stage' => PaymentStage::DownPayment,
            'amount' => fn (array $attributes) => PaymentSplit::amountFor($attributes['stage'], $this->total($attributes)),
            'status' => PaymentStatus::Submitted,
            'sender_bank' => 'Bank BCA',
            'sender_account_name' => fn (array $attributes) => User::query()->find($attributes['client_id'])?->name,
            'transferred_on' => now()->toDateString(),
            'proof_path' => 'payment-proofs/fake.jpg',
            'proof_original_name' => 'bukti.jpg',
            'proof_mime' => 'image/jpeg',
        ];
    }

    public function forBooking(Booking $booking): static
    {
        return $this->state(fn () => ['booking_id' => $booking->id, 'consultation_id' => null]);
    }

    public function forConsultation(Consultation $consultation): static
    {
        return $this->state(fn () => ['booking_id' => null, 'consultation_id' => $consultation->id]);
    }

    public function settlement(): static
    {
        return $this->state(fn () => ['stage' => PaymentStage::Settlement]);
    }

    public function verified(?User $admin = null): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Verified,
            'reviewed_at' => now(),
            'reviewed_by' => $admin?->id ?? User::factory()->admin(),
        ]);
    }

    public function rejected(string $reason = 'Nominal pada bukti tidak sesuai tagihan.'): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
            'reviewed_by' => User::factory()->admin(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function source(array $attributes): Booking|Consultation
    {
        return $attributes['booking_id'] !== null
            ? Booking::query()->findOrFail($attributes['booking_id'])
            : Consultation::query()->findOrFail($attributes['consultation_id']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function total(array $attributes): int
    {
        $source = $this->source($attributes);

        return (int) ($source instanceof Booking ? $source->offer_amount : $source->price);
    }
}
