<?php

namespace App\Modules\Search\Enums;

enum SearchType: string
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
