<?php

namespace App\Modules\Shared\Support;

/**
 * Pembuat gambar PNG data demo tanpa ekstensi GD: langit pasir hangat bergradasi
 * dengan siluet rumah sederhana bernuansa tanah liat, senada dengan palet Teman Arsitek.
 * Setiap baris disusun dari potongan warna (bukan per piksel) supaya tetap cepat.
 */
final class DemoPng
{
    private const SKY_TOP = [244, 236, 226];

    private const SKY_BOTTOM = [216, 196, 172];

    private const HOUSE = [196, 156, 116];

    private const ROOF = [128, 82, 48];

    private const GROUND = [206, 186, 162];

    public static function gradient(int $width, int $height, int $seed): string
    {
        $shape = self::houseShape($width, $height, $seed);
        $rows = '';
        for ($y = 0; $y < $height; $y++) {
            $rows .= "\0".self::row($y, $width, $height, $shape);
        }

        $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress($rows))
            .$chunk('IEND', '');
    }

    /** @return array<string, float> */
    private static function houseShape(int $width, int $height, int $seed): array
    {
        $houseWidth = $width * (0.42 + ($seed % 5) * 0.05);
        $left = ($width - $houseWidth) / 2 + (($seed % 3) - 1) * $width * 0.08;

        return [
            'left' => $left,
            'right' => $left + $houseWidth,
            'ground' => $height * 0.8,
            'wall' => $height * (0.5 + ($seed % 4) * 0.03),
            'peak' => $height * (0.24 + ($seed % 3) * 0.04),
        ];
    }

    /** @param array<string, float> $s */
    private static function row(int $y, int $width, int $height, array $s): string
    {
        if ($y >= $s['ground']) {
            return str_repeat(self::pixel(self::GROUND), $width);
        }
        $sky = self::pixel(self::mix(self::SKY_TOP, self::SKY_BOTTOM, $y / max(1, $height - 1)));
        if ($y >= $s['wall']) {
            return self::spans($width, $sky, self::bodySpans($y, $s));
        }
        if ($y >= $s['peak']) {
            $mid = ($s['left'] + $s['right']) / 2;
            $reach = ($s['right'] - $s['left']) / 2 * 1.08 * ($y - $s['peak']) / max(1, $s['wall'] - $s['peak']);

            return self::spans($width, $sky, [[$mid - $reach, $mid + $reach, self::pixel(self::ROOF)]]);
        }

        return str_repeat($sky, $width);
    }

    /**
     * Dinding dengan dua jendela dan satu pintu, dalam koordinat relatif lebar rumah.
     *
     * @param  array<string, float>  $s
     * @return list<array{0: float, 1: float, 2: string}>
     */
    private static function bodySpans(int $y, array $s): array
    {
        $wall = self::pixel(self::HOUSE);
        $glass = self::pixel(self::SKY_TOP);
        $span = $s['right'] - $s['left'];
        $at = fn (float $u) => $s['left'] + $span * $u;
        $v = ($y - $s['wall']) / max(1, $s['ground'] - $s['wall']);
        $spans = [[$s['left'], $s['right'], $wall]];
        if ($v > 0.22 && $v < 0.55) {
            $spans[] = [$at(0.14), $at(0.32), $glass];
            $spans[] = [$at(0.68), $at(0.86), $glass];
        }
        if ($v > 0.35) {
            $spans[] = [$at(0.44), $at(0.56), $glass];
        }

        return $spans;
    }

    /** @param list<array{0: float, 1: float, 2: string}> $spans */
    private static function spans(int $width, string $background, array $spans): string
    {
        $cells = array_fill(0, $width, $background);
        foreach ($spans as [$from, $to, $pixel]) {
            $start = max(0, (int) ceil($from));
            $end = min($width - 1, (int) floor($to));
            for ($x = $start; $x <= $end; $x++) {
                $cells[$x] = $pixel;
            }
        }

        return implode('', $cells);
    }

    private static function mix(array $a, array $b, float $t): array
    {
        return array_map(fn (int $i) => (int) round($a[$i] + ($b[$i] - $a[$i]) * $t), [0, 1, 2]);
    }

    private static function pixel(array $rgb): string
    {
        return chr(max(0, min(255, $rgb[0]))).chr(max(0, min(255, $rgb[1]))).chr(max(0, min(255, $rgb[2])));
    }
}
