<?php

namespace App\Modules\Booking\Support;

class BookingCode
{
    private const DIGITS = 6;

    public static function for(int $id): string
    {
        return config('teman_arsitek.booking.code_prefix')
            .'-'.str_pad((string) $id, self::DIGITS, '0', STR_PAD_LEFT);
    }
}
