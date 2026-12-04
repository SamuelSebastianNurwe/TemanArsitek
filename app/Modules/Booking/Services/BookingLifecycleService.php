<?php

namespace App\Modules\Booking\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Events\BookingCompleted;
use App\Modules\Booking\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Siklus akhir pesanan: arsitek mengajukan selesai, klien mengonfirmasi atau meminta revisi.
 * Setiap transisi: transaksi + kunci baris + cek ulang status asal.
 */
class BookingLifecycleService
{
    /**
     * Pelunasan belum dibayar: menunggu pelunasan. Sudah dibayar (setelah revisi): menunggu konfirmasi klien.
     *
     * @throws ValidationException key `status` bila proyek tidak sedang dikerjakan
     */
    public function requestCompletion(Booking $booking, ArchitectProfile $architect): Booking
    {
        return DB::transaction(function () use ($booking) {
            $locked = $this->lock($booking, BookingStatus::InProgress, 'Proyek tidak sedang dikerjakan.');
            $target = $locked->settlement_paid_at === null ? BookingStatus::AwaitingSettlement : BookingStatus::AwaitingConfirmation;

            $locked->moveTo($target);
            $locked->forceFill(['completion_requested_at' => now(), 'revision_note' => null])->save();

            return $locked;
        });
    }

    /**
     * @throws ValidationException key `status` bila pesanan tidak menunggu konfirmasi
     */
    public function confirmCompletion(Booking $booking, User $client): Booking
    {
        return DB::transaction(function () use ($booking) {
            $locked = $this->lock($booking, BookingStatus::AwaitingConfirmation, 'Pesanan ini tidak sedang menunggu konfirmasi selesai.');

            $locked->moveTo(BookingStatus::Completed);
            $locked->forceFill(['completion_confirmed_at' => now(), 'completed_at' => now()])->save();

            event(new BookingCompleted($locked));

            return $locked;
        });
    }

    /**
     * Dana pelunasan tetap ditahan; arsitek melanjutkan pekerjaan.
     *
     * @throws ValidationException key `status` bila pesanan tidak menunggu konfirmasi
     */
    public function requestRevision(Booking $booking, User $client, string $note): Booking
    {
        return DB::transaction(function () use ($booking, $note) {
            $locked = $this->lock($booking, BookingStatus::AwaitingConfirmation, 'Pesanan ini tidak sedang menunggu konfirmasi selesai.');

            $locked->moveTo(BookingStatus::InProgress);
            $locked->forceFill(['revision_note' => $note])->save();

            return $locked;
        });
    }

    private function lock(Booking $booking, BookingStatus $expected, string $message): Booking
    {
        $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

        if ($locked->status !== $expected) {
            throw ValidationException::withMessages(['status' => $message]);
        }

        return $locked;
    }
}
