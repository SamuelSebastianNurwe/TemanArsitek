<?php

namespace App\Modules\AdminDashboard\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\VerificationService;
use App\Modules\Auth\Services\UserAccountService;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Services\PortfolioReviewService;

class DashboardService
{
    public function __construct(
        private readonly UserAccountService $users,
        private readonly VerificationService $verification,
        private readonly PortfolioReviewService $portfolios,
    ) {}

    /**
     * @return array{users: array<string, int>, architects: array<string, int>, portfolios: array<string, int>, registrations: array<string, int>, queue: list<DashboardQueueItem>}
     */
    public function summary(): array
    {
        return [
            'users' => $this->users->countByRole(null),
            'architects' => $this->verification->countByStatus(null),
            'portfolios' => $this->portfolios->countByStatus(null),
            'registrations' => $this->users->registrationsPerMonth((int) config('teman_arsitek.admin_dashboard.registration_months')),
            'queue' => $this->queue(),
        ];
    }

    /**
     * @return list<DashboardQueueItem>
     */
    private function queue(): array
    {
        $limit = (int) config('teman_arsitek.admin_dashboard.queue_limit');

        return collect($this->verification->oldestPending($limit))
            ->map(fn (ArchitectProfile $profile) => $this->architectItem($profile))
            ->concat($this->portfolios->oldestPending($limit)->map(fn (Portfolio $portfolio) => $this->portfolioItem($portfolio)))
            ->sortBy(fn (DashboardQueueItem $item) => $item->submittedAt->getTimestamp())
            ->take($limit)
            ->values()
            ->all();
    }

    private function architectItem(ArchitectProfile $profile): DashboardQueueItem
    {
        return new DashboardQueueItem(
            id: $profile->id,
            type: DashboardQueueItem::TYPE_ARCHITECT,
            typeLabel: 'Verifikasi arsitek',
            name: $profile->user->name,
            city: $profile->city,
            photoUrl: $profile->photoPublicUrl(),
            submittedAt: $profile->submitted_at,
            url: route('admin.architects.show', $profile),
        );
    }

    private function portfolioItem(Portfolio $portfolio): DashboardQueueItem
    {
        $architect = $portfolio->architectProfile;

        return new DashboardQueueItem(
            id: $portfolio->id,
            type: DashboardQueueItem::TYPE_PORTFOLIO,
            typeLabel: 'Portofolio: '.$portfolio->title,
            name: $architect->user->name,
            city: $architect->city,
            photoUrl: $architect->photoPublicUrl(),
            submittedAt: $portfolio->submitted_at,
            url: route('admin-dashboard.portfolios.show', $portfolio),
        );
    }
}
