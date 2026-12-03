<?php

namespace App\Modules\Shared\Support;

/**
 * Pola LIKE yang memperlakukan input pengguna secara harfiah (% dan _ bukan wildcard).
 * Karakter escape "!" dipilih karena backslash di dalam literal SQL berbeda arti antara MySQL dan SQLite.
 */
final class LikePattern
{
    public const ESCAPE_CHAR = '!';

    public static function contains(string $term): string
    {
        $escaped = str_replace(
            [self::ESCAPE_CHAR, '%', '_'],
            [self::ESCAPE_CHAR.self::ESCAPE_CHAR, self::ESCAPE_CHAR.'%', self::ESCAPE_CHAR.'_'],
            $term,
        );

        return '%'.$escaped.'%';
    }
}
