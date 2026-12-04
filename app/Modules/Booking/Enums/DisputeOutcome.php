<?php

namespace App\Modules\Booking\Enums;

enum DisputeOutcome: string
{
    case Continue = 'continue';
    case Complete = 'complete';
    case Cancel = 'cancel';

    public function label(): string
    {
        return match ($this) {
            self::Continue => 'Lanjutkan pekerjaan',
            self::Complete => 'Nyatakan pekerjaan selesai',
            self::Cancel => 'Batalkan pesanan',
        };
    }
}
