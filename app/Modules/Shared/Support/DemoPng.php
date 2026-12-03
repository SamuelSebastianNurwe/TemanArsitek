<?php

namespace App\Modules\Shared\Support;

/**
 * Pembuat gambar PNG gradasi hijau untuk data demo, tanpa ekstensi GD.
 */
final class DemoPng
{
    public static function gradient(int $width, int $height, int $seed): string
    {
        $hueShift = ($seed * 37) % 60;
        $rows = '';
        for ($y = 0; $y < $height; $y++) {
            $t = $y / ($height - 1);
            $channel = fn (float $value) => chr(max(0, min(255, (int) $value)));
            $pixel = $channel(220 - 120 * $t).$channel(240 - 60 * $t + $hueShift / 3).$channel(195 - 100 * $t + $hueShift);
            $rows .= "\0".str_repeat($pixel, $width);
        }

        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress($rows))
            .$chunk('IEND', '');
    }
}
