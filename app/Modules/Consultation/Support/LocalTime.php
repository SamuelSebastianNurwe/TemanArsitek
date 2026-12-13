<?php

namespace App\Modules\Consultation\Support;

use Carbon\CarbonInterface;

/**
 * Waktu disimpan dalam zona aplikasi (UTC) dan ditampilkan dalam zona pengguna (WIB).
 */
final class LocalTime
{
    public static function of(CarbonInterface $moment): CarbonInterface
    {
        return $moment->copy()->setTimezone(config('teman_arsitek.consultation.display_timezone'));
    }

    public static function time(CarbonInterface $moment): string
    {
        return self::of($moment)->format('H:i');
    }

    /**
     * Tanggal dan jam lengkap dengan nama zona, mis. "13 Des 2026, 22:45 WIB".
     */
    public static function dateTime(CarbonInterface $moment, string $format = 'j M Y, H:i'): string
    {
        return self::of($moment)->locale('id')->translatedFormat($format).' '.config('teman_arsitek.consultation.display_timezone_label');
    }
}
