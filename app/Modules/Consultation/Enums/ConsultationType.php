<?php

namespace App\Modules\Consultation\Enums;

enum ConsultationType: string
{
    case Quick = 'quick';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Quick => 'Tanya Singkat',
            self::Paid => 'Konsultasi berbayar',
        };
    }
}
