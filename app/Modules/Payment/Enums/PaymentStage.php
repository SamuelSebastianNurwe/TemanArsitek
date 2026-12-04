<?php

namespace App\Modules\Payment\Enums;

enum PaymentStage: string
{
    case DownPayment = 'down_payment';
    case Settlement = 'settlement';

    public function label(): string
    {
        $percent = (int) config('teman_arsitek.payment.down_payment_percent');

        return match ($this) {
            self::DownPayment => "DP {$percent}%",
            self::Settlement => 'Pelunasan '.(100 - $percent).'%',
        };
    }
}
