<?php

namespace App\Modules\AdminDashboard\Http\Controllers\Api;

use App\Modules\AdminDashboard\Services\DashboardQueueItem;
use App\Modules\AdminDashboard\Services\DashboardService;
use App\Modules\AdminDashboard\Services\DashboardStat;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function stats(): JsonResponse
    {
        $summary = $this->dashboard->summary();

        return response()->json([
            'message' => 'OK',
            'data' => [
                'users' => $summary['users'],
                'architects' => $summary['architects'],
                'portfolios' => $summary['portfolios'],
                'registrations' => collect($summary['registrations'])
                    ->map(fn (int $total, string $month) => ['month' => $month, 'total' => $total])
                    ->values(),
                'queue' => array_map(fn (DashboardQueueItem $item) => [
                    'type' => $item->type,
                    'type_label' => $item->typeLabel,
                    'name' => $item->name,
                    'submitted_at' => $item->submittedAt->toIso8601String(),
                    'id' => $item->id,
                ], $summary['queue']),
                'extra_stats' => array_map(fn (DashboardStat $stat) => [
                    'label' => $stat->label,
                    'value' => $stat->value,
                    'hint' => $stat->hint,
                    'url' => $stat->url,
                ], $summary['extra_stats']),
            ],
        ]);
    }
}
