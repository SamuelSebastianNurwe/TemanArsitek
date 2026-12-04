<?php

namespace App\Modules\Payment\Enums;

enum PayableType: string
{
    case Booking = 'booking';
    case Consultation = 'consultation';

    public function label(): string
    {
        return match ($this) {
            self::Booking => 'Pesanan',
            self::Consultation => 'Konsultasi',
        };
    }
}
