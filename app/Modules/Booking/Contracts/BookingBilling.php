<?php

namespace App\Modules\Booking\Contracts;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Kaitan penagihan pesanan untuk modul Payment (Azra). Dipanggil di dalam transaksi pemanggil.
 */
interface BookingBilling
{
    public function find(int $bookingId): ?Booking;

    /**
     * awaiting_down_payment menjadi in_progress (started_at).
     *
     * @throws ValidationException key `status` bila pesanan tidak sedang menunggu DP
     */
    public function markDownPaymentPaid(int $bookingId): Booking;

    /**
     * awaiting_settlement menjadi awaiting_confirmation (settlement_paid_at). Tidak men-dispatch
     * BookingCompleted: pesanan menunggu konfirmasi klien.
     *
     * @throws ValidationException key `status` bila pesanan tidak sedang menunggu pelunasan
     */
    public function markSettlementPaid(int $bookingId): Booking;

    /**
     * True bila pesanan berstatus disputed.
     */
    public function isOnHold(int $bookingId): bool;

    /**
     * Pesanan klien yang menunggu DP atau pelunasan, dengan architectProfile.user.
     *
     * @return Collection<int, Booking>
     */
    public function dueForClient(User $client): Collection;
}
