<?php

namespace App\Modules\Catalog\Enums;

enum ServicePackageType: string
{
    case Consultation = 'consultation';
    case Project = 'project';

    public function label(): string
    {
        return match ($this) {
            self::Consultation => 'Konsultasi berbayar',
            self::Project => 'Paket proyek',
        };
    }
}
