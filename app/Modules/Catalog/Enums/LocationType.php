<?php

namespace App\Modules\Catalog\Enums;

enum LocationType: string
{
    case City = 'kota';
    case Regency = 'kabupaten';

    public function label(): string
    {
        return match ($this) {
            self::City => 'Kota',
            self::Regency => 'Kabupaten',
        };
    }
}
