<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Enums\DisputeOutcome;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingCompleted;
use App\Modules\Booking\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sengketa pesanan: peserta melapor, admin memutuskan.
 * Setiap transisi: transaksi + kunci baris + cek ulang status asal.
 */
class DisputeService
{
    /**
     * @throws ValidationException key `status` bila pesanan tidak berada pada tahap yang bisa disengketakan
     */
    public function open(Booking $booking, User $actor, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->status->canBeDisputed()) {
                throw ValidationException::withMessages([
                    'status' => 'Sengketa hanya bisa dibuka saat proyek berjalan, menunggu konfirmasi, atau menunggu pelunasan.',
                ]);
            }

            $locked->forceFill(['status_before_dispute' => $locked->status]);
            $locked->moveTo(BookingStatus::Disputed);
            $locked->forceFill([
                'dispute_reason' => $reason,
                'disputed_by' => $actor->id,
                'disputed_at' => now(),
                'dispute_outcome' => null,
                'dispute_resolution' => null,
                'dispute_resolved_by' => null,
                'dispute_resolved_at' => null,
            ])->save();

            return $locked;
        });
    }

    /**
     * @throws ValidationException key `status` bila pesanan tidak sedang bersengketa
     */
    public function resolve(Booking $booking, User $admin, DisputeOutcome $outcome, string $resolution): Booking
    {
        return DB::transaction(function () use ($booking, $admin, $outcome, $resolution) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->status !== BookingStatus::Disputed) {
                throw ValidationException::withMessages(['status' => 'Pesanan ini tidak sedang bersengketa.']);
            }

            match ($outcome) {
                DisputeOutcome::Continue => $this->continueWork($locked),
                DisputeOutcome::Complete => $this->completeWork($locked),
                DisputeOutcome::Cancel => $this->cancelOrder($locked, $admin, $resolution),
            };

            $locked->forceFill([
                'dispute_outcome' => $outcome,
                'dispute_resolution' => $resolution,
                'dispute_resolved_by' => $admin->id,
                'dispute_resolved_at' => now(),
            ])->save();

            $this->dispatchOutcomeEvent($locked, $outcome);

            return $locked;
        });
    }

    private function continueWork(Booking $locked): void
    {
        $locked->moveTo($locked->status_before_dispute ?? BookingStatus::InProgress);
    }

    private function completeWork(Booking $locked): void
    {
        if ($locked->settlement_paid_at === null) {
            $locked->moveTo(BookingStatus::AwaitingSettlement);
            $locked->forceFill(['completion_requested_at' => $locked->completion_requested_at ?? now()]);

            return;
        }

        $locked->moveTo(BookingStatus::Completed);
        $locked->forceFill(['completion_confirmed_at' => now(), 'completed_at' => now()]);
    }

    private function cancelOrder(Booking $locked, User $admin, string $resolution): void
    {
        $locked->moveTo(BookingStatus::Cancelled);
        $locked->forceFill([
            'cancellation_reason' => $resolution,
            'cancelled_by' => $admin->id,
            'cancelled_at' => now(),
        ]);
    }

    private function dispatchOutcomeEvent(Booking $locked, DisputeOutcome $outcome): void
    {
        if ($outcome === DisputeOutcome::Cancel) {
            event(new BookingCancelled($locked));
        } elseif ($locked->status === BookingStatus::Completed) {
            event(new BookingCompleted($locked));
        }
    }
}
