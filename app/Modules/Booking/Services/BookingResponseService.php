<?php

namespace App\Modules\Booking\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Events\BookingAccepted;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingRejected;
use App\Modules\Booking\Models\Booking;
use App\Modules\Payment\Contracts\PaymentLedger;
use App\Modules\Payment\Enums\PayableType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tanggapan arsitek atas pesanan dan keputusan klien sebelum DP. Setiap transisi:
 * transaksi + kunci baris + cek ulang status asal.
 */
class BookingResponseService
{
    private const DEFAULT_DECLINE_REASON = 'Klien menolak penawaran.';

    public function __construct(private readonly PaymentLedger $ledger) {}

    /**
     * @throws ValidationException bila pesanan tidak lagi menunggu tanggapan
     */
    public function sendOffer(Booking $booking, ArchitectProfile $architect, int $amount, string $scope, int $durationDays): Booking
    {
        return DB::transaction(function () use ($booking, $amount, $scope, $durationDays) {
            $locked = $this->lock($booking, [BookingStatus::Pending], 'Pesanan ini sudah ditanggapi atau dibatalkan.');
            $locked->moveTo(BookingStatus::Offered);
            $locked->forceFill([
                'offer_amount' => $amount,
                'offer_scope' => $scope,
                'offer_duration_days' => $durationDays,
                'responded_at' => now(),
            ])->save();

            event(new BookingAccepted($locked));

            return $locked;
        });
    }

    /**
     * @throws ValidationException bila pesanan tidak lagi menunggu tanggapan
     */
    public function reject(Booking $booking, ArchitectProfile $architect, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $reason) {
            $locked = $this->lock($booking, [BookingStatus::Pending], 'Pesanan ini sudah ditanggapi atau dibatalkan.');
            $locked->moveTo(BookingStatus::Rejected);
            $locked->forceFill(['rejection_reason' => $reason, 'responded_at' => now()])->save();

            event(new BookingRejected($locked));

            return $locked;
        });
    }

    /**
     * @throws ValidationException bila penawaran tidak lagi terbuka
     */
    public function acceptOffer(Booking $booking, User $client): Booking
    {
        return DB::transaction(function () use ($booking) {
            $locked = $this->lock($booking, [BookingStatus::Offered], 'Penawaran ini tidak bisa disetujui lagi.');
            $locked->moveTo(BookingStatus::AwaitingDownPayment);
            $locked->forceFill(['offer_accepted_at' => now()])->save();

            return $locked;
        });
    }

    /**
     * @throws ValidationException bila penawaran tidak lagi terbuka
     */
    public function declineOffer(Booking $booking, User $client, ?string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $client, $reason) {
            $locked = $this->lock($booking, [BookingStatus::Offered], 'Penawaran ini tidak bisa ditolak lagi.');

            return $this->cancelLocked($locked, $client, $reason ?: self::DEFAULT_DECLINE_REASON);
        });
    }

    /**
     * @throws ValidationException bila pesanan sudah lewat tahap pembatalan
     */
    public function cancel(Booking $booking, User $client, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $client, $reason) {
            $locked = $this->lock(
                $booking,
                [BookingStatus::Pending, BookingStatus::AwaitingDownPayment],
                'Pesanan ini tidak bisa dibatalkan lagi.',
            );

            if ($this->ledger->hasPendingSubmission(PayableType::Booking, $locked->id)) {
                throw ValidationException::withMessages(['status' => 'Bukti DP sedang diverifikasi admin, pesanan belum bisa dibatalkan.']);
            }

            return $this->cancelLocked($locked, $client, $reason);
        });
    }

    private function cancelLocked(Booking $locked, User $client, string $reason): Booking
    {
        $locked->moveTo(BookingStatus::Cancelled);
        $locked->forceFill([
            'cancellation_reason' => $reason,
            'cancelled_by' => $client->id,
            'cancelled_at' => now(),
        ])->save();

        event(new BookingCancelled($locked));

        return $locked;
    }

    /**
     * @param  list<BookingStatus>  $allowed
     */
    private function lock(Booking $booking, array $allowed, string $message): Booking
    {
        $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

        if (! in_array($locked->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }

        return $locked;
    }
}
