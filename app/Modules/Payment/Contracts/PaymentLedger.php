<?php

namespace App\Modules\Payment\Contracts;

use App\Modules\Payment\Enums\PayableType;
use App\Modules\Payment\Models\Payment;
use Illuminate\Database\Eloquent\Collection;

/**
 * Pembacaan catatan pembayaran untuk modul lain (mis. Booking menolak pembatalan saat bukti sedang ditinjau).
 */
interface PaymentLedger
{
    /**
     * True bila ada bukti berstatus submitted untuk sumber ini.
     */
    public function hasPendingSubmission(PayableType $type, int $sourceId): bool;

    /**
     * Semua pembayaran sumber ini (urut id) beserta payout.
     *
     * @return Collection<int, Payment>
     */
    public function forSource(PayableType $type, int $sourceId): Collection;
}
