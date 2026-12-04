<?php

namespace App\Modules\Payment\Support;

use App\Modules\Payment\Enums\PaymentStage;
use InvalidArgumentException;

/**
 * Satu-satunya tempat rumus DP dan pelunasan; sisa rupiah ganjil masuk pelunasan.
 */
final class PaymentSplit
{
    public static function downPayment(int $total): int
    {
        self::guard($total);

        return intdiv($total * (int) config('teman_arsitek.payment.down_payment_percent'), 100);
    }

    public static function settlement(int $total): int
    {
        return $total - self::downPayment($total);
    }

    public static function amountFor(PaymentStage $stage, int $total): int
    {
        return match ($stage) {
            PaymentStage::DownPayment => self::downPayment($total),
            PaymentStage::Settlement => self::settlement($total),
        };
    }

    private static function guard(int $total): void
    {
        if ($total < 0) {
            throw new InvalidArgumentException('Total tagihan tidak boleh negatif.');
        }
    }
}
