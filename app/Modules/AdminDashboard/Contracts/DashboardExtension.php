<?php

namespace App\Modules\AdminDashboard\Contracts;

use App\Modules\AdminDashboard\Services\DashboardQueueItem;
use App\Modules\AdminDashboard\Services\DashboardStat;

/**
 * Modul lain menambah antrean dan kartu statistik dasbor admin dengan mendaftarkan
 * kelas yang mengimplementasikan kontrak ini ke tag TAG di register() provider-nya.
 */
interface DashboardExtension
{
    public const TAG = 'admin-dashboard.extensions';

    /**
     * @return list<DashboardQueueItem> item tertua dulu, maksimal $limit
     */
    public function queueItems(int $limit): array;

    /**
     * @return list<DashboardStat>
     */
    public function stats(): array;
}
