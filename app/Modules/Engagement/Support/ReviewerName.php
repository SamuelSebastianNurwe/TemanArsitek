<?php

namespace App\Modules\Engagement\Support;

/**
 * Nama pengulas di publik disingkat (P-15): kata pertama + inisial kata terakhir.
 */
class ReviewerName
{
    public static function short(string $fullName): string
    {
        $words = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($words) < 2) {
            return $words[0] ?? '';
        }

        return $words[0].' '.mb_strtoupper(mb_substr(end($words), 0, 1)).'.';
    }
}
