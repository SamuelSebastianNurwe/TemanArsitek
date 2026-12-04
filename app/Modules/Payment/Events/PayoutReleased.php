<?php

namespace App\Modules\Payment\Events;

use App\Modules\Payment\Models\Payout;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Admin mencatat transfer dana ke arsitek.
 */
final class PayoutReleased implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Payout $payout) {}
}
