<?php

namespace App\Modules\Booking\Database\Factories;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Models\ServicePackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Bawaan: pesanan berstatus pending dengan paket proyek milik arsitek yang sama.
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    private const DEFAULT_OFFER = 18_000_000;

    private const DEFAULT_DURATION_DAYS = 45;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => BookingStatus::Pending,
            'client_id' => User::factory()->client(),
            'architect_id' => ArchitectProfile::factory()->verified(),
            'service_id' => fn (array $attributes) => ServicePackage::factory()
                ->create(['architect_id' => $attributes['architect_id']])
                ->id,
            'package_name' => fn (array $attributes) => ServicePackage::query()->find($attributes['service_id'])?->name,
            'package_price_label' => fn (array $attributes) => ServicePackage::query()->find($attributes['service_id'])?->priceLabel(),
            'site_location' => 'Kota Bandung, Antapani',
            'requirements' => fake('id_ID')->paragraph(),
        ];
    }

    public function offered(int $amount = self::DEFAULT_OFFER): static
    {
        return $this->state(fn () => $this->stage(BookingStatus::Offered, $amount));
    }

    public function rejected(string $reason = 'Jadwal saya penuh sampai akhir tahun.'): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Rejected,
            'rejection_reason' => $reason,
            'responded_at' => now(),
        ]);
    }

    public function awaitingDownPayment(int $amount = self::DEFAULT_OFFER): static
    {
        return $this->state(fn () => $this->stage(BookingStatus::AwaitingDownPayment, $amount));
    }

    public function inProgress(int $amount = self::DEFAULT_OFFER): static
    {
        return $this->state(fn () => $this->stage(BookingStatus::InProgress, $amount));
    }

    public function awaitingConfirmation(int $amount = self::DEFAULT_OFFER): static
    {
        return $this->state(fn () => $this->stage(BookingStatus::AwaitingConfirmation, $amount))
            ->settlementPaid();
    }

    public function awaitingSettlement(int $amount = self::DEFAULT_OFFER): static
    {
        return $this->state(fn () => $this->stage(BookingStatus::AwaitingSettlement, $amount));
    }

    public function completed(int $amount = self::DEFAULT_OFFER): static
    {
        return $this->state(fn () => $this->stage(BookingStatus::Completed, $amount) + [
            'completion_confirmed_at' => now(),
            'completed_at' => now(),
        ])->settlementPaid();
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Cancelled,
            'cancellation_reason' => 'Rencana pembangunan ditunda.',
            'cancelled_at' => now(),
        ])->afterMaking(fn (Booking $booking) => $booking->forceFill(['cancelled_by' => $booking->client_id]));
    }

    public function disputed(BookingStatus $from = BookingStatus::InProgress): static
    {
        $paid = $from === BookingStatus::AwaitingConfirmation ? ['settlement_paid_at' => now()] : [];

        return $this->state(fn () => array_merge($this->stage($from, self::DEFAULT_OFFER), $paid, [
            'status' => BookingStatus::Disputed,
            'status_before_dispute' => $from,
            'dispute_reason' => 'Arsitek tidak memberi kabar selama tiga minggu.',
            'disputed_at' => now(),
        ]))->afterMaking(fn (Booking $booking) => $booking->forceFill(['disputed_by' => $booking->client_id]));
    }

    public function settlementPaid(): static
    {
        return $this->state(fn () => ['settlement_paid_at' => now()]);
    }

    public function forClient(User $client): static
    {
        return $this->state(fn () => ['client_id' => $client->id]);
    }

    /**
     * Mengarahkan paket (dan salinan namanya) ke paket proyek milik arsitek tersebut.
     */
    public function forArchitect(ArchitectProfile $profile): static
    {
        return $this->state(function () use ($profile) {
            $package = ServicePackage::factory()->create(['architect_id' => $profile->id]);

            return [
                'architect_id' => $profile->id,
                'service_id' => $package->id,
                'package_name' => $package->name,
                'package_price_label' => $package->priceLabel(),
            ];
        });
    }

    public function withDesign(Design $design): static
    {
        return $this->state(fn () => ['design_id' => $design->id, 'design_title' => $design->title]);
    }

    /**
     * Kolom status dan stempel waktu kumulatif sampai tahap yang diminta.
     *
     * @return array<string, mixed>
     */
    private function stage(BookingStatus $status, int $amount): array
    {
        $now = now();
        $offer = [
            'offer_amount' => $amount,
            'offer_scope' => 'Denah, tampak, dan gambar kerja dua lantai dengan satu kali revisi.',
            'offer_duration_days' => self::DEFAULT_DURATION_DAYS,
            'responded_at' => $now,
        ];
        $accepted = $offer + ['offer_accepted_at' => $now];
        $started = $accepted + ['started_at' => $now];
        $requested = $started + ['completion_requested_at' => $now];

        $columns = match ($status) {
            BookingStatus::Offered => $offer,
            BookingStatus::AwaitingDownPayment => $accepted,
            BookingStatus::InProgress => $started,
            BookingStatus::AwaitingSettlement, BookingStatus::AwaitingConfirmation, BookingStatus::Completed => $requested,
            default => [],
        };

        return ['status' => $status] + $columns;
    }
}
