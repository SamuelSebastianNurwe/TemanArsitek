<?php

namespace App\Modules\Engagement\Enums;

enum ReviewStatus: string
{
    case Published = 'published';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Published => 'Tampil',
            self::Hidden => 'Disembunyikan admin',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Published => 'success',
            self::Hidden => 'danger',
        };
    }
}
