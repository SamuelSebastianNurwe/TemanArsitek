<?php

namespace App\Modules\Consultation\Support;

use Carbon\CarbonImmutable;

final readonly class QuickQuota
{
    public int $remaining;

    public function __construct(
        public int $limit,
        public int $used,
        public ?CarbonImmutable $renewsAt,
    ) {
        $this->remaining = max(0, $limit - $used);
    }

    public function isExhausted(): bool
    {
        return $this->remaining === 0;
    }
}
