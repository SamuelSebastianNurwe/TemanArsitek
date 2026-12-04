<?php

namespace App\Modules\Payment\Events;

use App\Modules\Payment\Models\Payment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Admin menolak bukti pembayaran beserta alasannya.
 */
final class PaymentRejected implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Payment $payment) {}
}
