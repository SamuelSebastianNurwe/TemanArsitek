<?php

namespace App\Modules\Consultation\Contracts;

use App\Modules\Consultation\Models\Consultation;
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
}
