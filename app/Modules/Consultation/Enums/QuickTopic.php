<?php

namespace App\Modules\Consultation\Enums;

enum QuickTopic: string
{
    case Cost = 'cost';
    case Duration = 'duration';
    case Permit = 'permit';
    case Process = 'process';
    case Payment = 'payment';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cost => 'Perkiraan biaya jasa desain',
            self::Duration => 'Lama pengerjaan desain',
            self::Permit => 'Perizinan bangunan (PBG)',
            self::Process => 'Alur kerja dengan arsitek',
            self::Payment => 'Cara pembayaran',
            self::Other => 'Pertanyaan lain',
        };
    }
}
