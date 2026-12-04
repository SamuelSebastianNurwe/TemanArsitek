<?php

namespace App\Modules\Consultation\Contracts;

use App\Modules\Auth\Models\User;
use App\Modules\Consultation\Models\Consultation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Kaitan pembayaran konsultasi berbayar untuk modul Payment (Azra).
 */
interface ConsultationBilling
{
    /**
     * Konsultasi berbayar berstatus awaiting_payment, atau null. Payment membaca price untuk DP/pelunasan.
     */
    public function findAwaitingPayment(int $consultationId): ?Consultation;

    /**
     * awaiting_payment menjadi active (paid_at, started_at, pesan sistem).
     *
     * @throws ValidationException key `status` bila konsultasi tidak sedang menunggu pembayaran
     */
    public function markPaid(int $consultationId): Consultation;

    /**
     * Konsultasi berbayar berstatus apa pun (bukan tanya singkat), atau null. Dipakai untuk menyusun tagihan.
     */
    public function findPaid(int $consultationId): ?Consultation;

    /**
     * Konsultasi berbayar milik klien yang masih bisa ditagih (awaiting_payment atau completed),
     * dengan architectProfile.user.
     *
     * @return Collection<int, Consultation>
     */
    public function billableForClient(User $client): Collection;
}
