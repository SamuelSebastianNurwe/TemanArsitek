<?php

namespace App\Modules\Catalog\Support;

class Rupiah
{
    public static function format(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    public static function range(int $min, ?int $max): string
    {
        if ($max === null || $max === $min) {
            return self::format($min);
        }

        return self::format($min).' – '.self::format($max);
    }
}
