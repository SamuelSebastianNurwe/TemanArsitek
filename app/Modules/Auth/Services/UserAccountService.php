<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\User;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class UserAccountService
{
    public function __construct(private readonly AuthService $authService) {}

    /**
     * Akun nonaktif langsung kehilangan token API; sesi web berakhir di permintaan
     * berikutnya lewat middleware "active".
     */
    public function changeStatus(User $target, UserStatus $status): User
    {
        $target->forceFill(['status' => $status])->save();

        if ($status === UserStatus::Inactive) {
            $this->authService->revokeApiToken($target);
        }

        return $target;
    }

    public function paginateForAdmin(?string $search, ?UserRole $role, ?UserStatus $status): LengthAwarePaginator
    {
        return $this->searchQuery($search)
            ->when($role, fn (Builder $query) => $query->where('role', $role->value))
            ->when($status, fn (Builder $query) => $query->where('status', $status->value))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * Jumlah akun per peran (satu query GROUP BY) + "all", untuk tab filter.
     *
     * @return array<string, int>
     */
    public function countByRole(?string $search): array
    {
        $counts = $this->searchQuery($search)
            ->toBase()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $result = [];
        foreach (UserRole::cases() as $case) {
            $result[$case->value] = (int) ($counts[$case->value] ?? 0);
        }
        $result['all'] = array_sum($result);

        return $result;
    }

    /**
     * Pendaftar per bulan ('Y-m') dari bulan tertua ke bulan berjalan; bulan kosong = 0.
     * Dikelompokkan di PHP agar portabel antara SQLite dan MySQL.
     *
     * @return array<string, int>
     */
    public function registrationsPerMonth(int $months): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $result = [];
        for ($i = 0; $i < $months; $i++) {
            $result[$start->copy()->addMonths($i)->format('Y-m')] = 0;
        }

        User::query()->where('created_at', '>=', $start)->pluck('created_at')
            ->each(function ($createdAt) use (&$result) {
                $result[$createdAt->format('Y-m')]++;
            });

        return $result;
    }

    /**
     * @return Builder<User>
     */
    private function searchQuery(?string $search): Builder
    {
        $search = trim((string) $search);

        return User::query()->when($search !== '', function (Builder $query) use ($search) {
            $pattern = LikePattern::contains($search);
            $escape = LikePattern::ESCAPE_CHAR;

            $query->where(fn (Builder $query) => $query
                ->whereRaw("name LIKE ? ESCAPE '{$escape}'", [$pattern])
                ->orWhereRaw("email LIKE ? ESCAPE '{$escape}'", [$pattern]));
        });
    }
}
