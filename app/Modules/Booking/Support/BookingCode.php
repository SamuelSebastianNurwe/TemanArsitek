<?php

namespace App\Modules\Booking\Support;

class BookingCode
{
    public static function for(int $id): string
    {
        return config('teman_arsitek.booking.code_prefix')
            .str_pad((string) $id, config('teman_arsitek.booking.code_length'), '0', STR_PAD_LEFT);
    }
}
