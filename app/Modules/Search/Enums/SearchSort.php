<?php

namespace App\Modules\Search\Enums;

enum SearchSort: string
{
    case Newest = 'newest';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';

    public function label(): string
    {
        return match ($this) {
            self::Newest => 'Terbaru',
            self::PriceAsc => 'Harga termurah',
            self::PriceDesc => 'Harga termahal',
        };
    }
}
