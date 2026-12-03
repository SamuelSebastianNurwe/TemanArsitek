<?php

namespace App\Modules\AdminDashboard\Services;

use Carbon\CarbonInterface;

final readonly class DashboardQueueItem
{
    public const TYPE_ARCHITECT = 'architect';

    public const TYPE_PORTFOLIO = 'portfolio';

    public function __construct(
        public int $id,
        public string $type,
        public string $typeLabel,
        public string $name,
        public ?string $city,
        public ?string $photoUrl,
        public CarbonInterface $submittedAt,
        public string $url,
    ) {}
}
