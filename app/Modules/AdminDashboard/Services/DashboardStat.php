<?php

namespace App\Modules\AdminDashboard\Services;

final readonly class DashboardStat
{
    public function __construct(
        public string $label,
        public string $value,
        public ?string $hint,
        public ?string $url,
    ) {}
}
