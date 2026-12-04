<?php

namespace App\Modules\Engagement\Enums;

/**
 * Tab pada "Favorit Saya".
 */
enum FavoriteType: string
{
    case Designs = 'designs';
    case Architects = 'architects';

    public function label(): string
    {
        return match ($this) {
            self::Designs => 'Desain',
            self::Architects => 'Arsitek',
        };
    }
}
