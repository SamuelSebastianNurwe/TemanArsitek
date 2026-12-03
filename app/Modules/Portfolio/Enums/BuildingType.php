<?php

namespace App\Modules\Portfolio\Enums;

enum BuildingType: string
{
    case Residential = 'residential';
    case Rental = 'rental';
    case Commercial = 'commercial';
    case Interior = 'interior';
    case Renovation = 'renovation';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Residential => 'Rumah tinggal',
            self::Rental => 'Hunian sewa',
            self::Commercial => 'Komersial',
            self::Interior => 'Interior',
            self::Renovation => 'Renovasi',
            self::Other => 'Lainnya',
        };
    }

    /**
     * @return array<string, string> nilai => label, urutan deklarasi
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
