<?php

namespace App\Modules\Catalog\Enums;

enum DesignStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Terbit',
            self::Hidden => 'Disembunyikan admin',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Published => 'success',
            self::Hidden => 'danger',
        };
    }

    /**
     * Status yang boleh dipilih arsitek (Hidden hanya diatur admin).
     *
     * @return list<self>
     */
    public static function architectChoices(): array
    {
        return [self::Draft, self::Published];
    }
}
