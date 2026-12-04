<?php

namespace App\Modules\Engagement\Support;

/**
 * Ringkasan rating arsitek dari ulasan yang tampil (P-14).
 */
final readonly class RatingSummary
{
    private const HIGHEST_RATING = 5;

    private const LOWEST_RATING = 1;

    /**
     * @param  array<int, int>  $distribution  kunci 5..1 => jumlah ulasan
     */
    public function __construct(
        public float $average,
        public int $count,
        public array $distribution,
    ) {}

    /**
     * @param  array<int, int|string>  $countsByRating  rating => jumlah (rating tanpa ulasan boleh tidak ada)
     */
    public static function fromCounts(array $countsByRating): self
    {
        $distribution = [];
        $total = 0;
        $sum = 0;

        foreach (range(self::HIGHEST_RATING, self::LOWEST_RATING) as $rating) {
            $count = (int) ($countsByRating[$rating] ?? 0);
            $distribution[$rating] = $count;
            $total += $count;
            $sum += $rating * $count;
        }

        return new self($total > 0 ? round($sum / $total, 1) : 0.0, $total, $distribution);
    }

    public function averageLabel(): string
    {
        return number_format($this->average, 1, ',', '.');
    }

    /**
     * Persentase batang distribusi untuk satu rating (0 bila belum ada ulasan).
     */
    public function share(int $rating): int
    {
        return $this->count > 0 ? (int) round($this->distribution[$rating] / $this->count * 100) : 0;
    }

    /**
     * @return array{average: float, count: int, distribution: array<int, int>}
     */
    public function toArray(): array
    {
        return ['average' => $this->average, 'count' => $this->count, 'distribution' => $this->distribution];
    }
}
