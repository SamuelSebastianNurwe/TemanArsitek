<?php

namespace App\Modules\Payment\Events;

use App\Modules\Payment\Models\Payment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Admin memverifikasi bukti pembayaran.
 */
final class PaymentVerified implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Payment $payment) {}
}
