<?php

namespace App\Modules\Payment\Events;

use App\Modules\Payment\Models\Payment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Klien mengunggah bukti DP atau pelunasan.
 */
final class PaymentSubmitted implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Payment $payment) {}
}
