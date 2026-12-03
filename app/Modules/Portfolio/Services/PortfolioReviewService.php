<?php

namespace App\Modules\Portfolio\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Events\PortfolioApproved;
use App\Modules\Portfolio\Events\PortfolioRejected;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PortfolioReviewService
{
    public function approve(Portfolio $portfolio, User $admin): Portfolio
    {
        return $this->decide($portfolio, $admin, PortfolioStatus::Approved, null);
    }

    public function reject(Portfolio $portfolio, User $admin, string $reason): Portfolio
    {
        return $this->decide($portfolio, $admin, PortfolioStatus::Rejected, $reason);
    }

    /**
     * Daftar untuk admin: menunggu (terlama diajukan) dulu, lalu sisanya yang terbaru diubah.
     */
    public function paginateForAdmin(?string $search, ?PortfolioStatus $status): LengthAwarePaginator
    {
        $pendingFirst = "CASE WHEN portfolios.status = '".PortfolioStatus::Pending->value."' THEN 0 ELSE 1 END";

        return $this->searchQuery($search)
            ->when($status, fn (Builder $query) => $query->where('portfolios.status', $status->value))
            ->with(['architectProfile.user', 'coverImage'])
            ->withCount('images')
            ->orderByRaw($pendingFirst)
            ->orderByRaw("CASE WHEN ({$pendingFirst}) = 0 THEN portfolios.submitted_at END ASC")
            ->orderByDesc('portfolios.updated_at')
            ->orderByDesc('portfolios.id')
            ->paginate(config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * Jumlah portofolio per status (satu query GROUP BY) + "all", untuk tab filter.
     *
     * @return array<string, int>
     */
    public function countByStatus(?string $search): array
    {
        $counts = $this->searchQuery($search)
            ->toBase()
            ->selectRaw('portfolios.status, COUNT(*) as total')
            ->groupBy('portfolios.status')
            ->pluck('total', 'status');

        $result = [];
        foreach (PortfolioStatus::cases() as $case) {
            $result[$case->value] = (int) ($counts[$case->value] ?? 0);
        }
        $result['all'] = array_sum($result);

        return $result;
    }

    /**
     * @return Collection<int, Portfolio>
     */
    public function oldestPending(int $limit): Collection
    {
        return Portfolio::query()
            ->withStatus(PortfolioStatus::Pending)
            ->with('architectProfile.user')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Builder<Portfolio>
     */
    private function searchQuery(?string $search): Builder
    {
        $search = trim((string) $search);

        return Portfolio::query()->when($search !== '', function (Builder $query) use ($search) {
            $pattern = LikePattern::contains($search);
            $escape = LikePattern::ESCAPE_CHAR;

            $query->where(function (Builder $query) use ($pattern, $escape) {
                $query->whereRaw("portfolios.title LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw("portfolios.location LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('architectProfile.user', fn (Builder $user) => $user
                        ->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern])
                        ->orWhereRaw("users.email LIKE ? ESCAPE '{$escape}'", [$pattern]));
            });
        });
    }

    private function decide(Portfolio $portfolio, User $admin, PortfolioStatus $decision, ?string $reason): Portfolio
    {
        return DB::transaction(function () use ($portfolio, $admin, $decision, $reason) {
            // Kunci baris dan baca ulang status, supaya dua keputusan bersamaan tidak sama-sama lolos.
            $locked = Portfolio::whereKey($portfolio->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PortfolioStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya portofolio yang menunggu tinjauan yang bisa diputuskan.',
                ]);
            }

            $locked->forceFill([
                'status' => $decision,
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ])->save();

            $portfolio->refresh();
            $this->dispatchDecision($portfolio, $admin, $decision, $reason);

            return $portfolio;
        });
    }

    private function dispatchDecision(Portfolio $portfolio, User $admin, PortfolioStatus $decision, ?string $reason): void
    {
        if ($decision === PortfolioStatus::Approved) {
            event(new PortfolioApproved($portfolio, $admin));

            return;
        }

        event(new PortfolioRejected($portfolio, $admin, (string) $reason));
    }
}
