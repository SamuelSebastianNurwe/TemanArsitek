<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Design;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DesignModerationService
{
    /**
     * @throws ValidationException desain tidak sedang terbit
     */
    public function hide(Design $design, User $admin, string $reason): Design
    {
        return $this->transition($design, DesignStatus::Published, 'Hanya desain yang sedang terbit yang bisa disembunyikan.', [
            'status' => DesignStatus::Hidden,
            'hidden_reason' => $reason,
            'hidden_at' => now(),
            'hidden_by' => $admin->id,
        ]);
    }

    /**
     * @throws ValidationException desain tidak sedang disembunyikan
     */
    public function restore(Design $design): Design
    {
        return $this->transition($design, DesignStatus::Hidden, 'Hanya desain yang disembunyikan yang bisa dipulihkan.', [
            'status' => DesignStatus::Published,
            'hidden_reason' => null,
            'hidden_at' => null,
            'hidden_by' => null,
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, Design>
     */
    public function paginateForAdmin(?string $search, ?DesignStatus $status): LengthAwarePaginator
    {
        return $this->searchQuery($search)
            ->when($status, fn (Builder $query) => $query->where('designs.status', $status->value))
            ->with(['coverImage', 'category', 'architectProfile.user'])
            ->orderByDesc('designs.updated_at')
            ->orderByDesc('designs.id')
            ->paginate(config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * Jumlah desain per status (satu query GROUP BY) + "all", untuk tab filter.
     *
     * @return array<string, int>
     */
    public function countByStatus(?string $search = null): array
    {
        $counts = $this->searchQuery($search)
            ->toBase()
            ->selectRaw('designs.status, COUNT(*) as total')
            ->groupBy('designs.status')
            ->pluck('total', 'status');

        $result = [];
        foreach ([DesignStatus::Published, DesignStatus::Hidden, DesignStatus::Draft] as $case) {
            $result[$case->value] = (int) ($counts[$case->value] ?? 0);
        }
        $result['all'] = array_sum($result);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function transition(Design $design, DesignStatus $expected, string $message, array $changes): Design
    {
        return DB::transaction(function () use ($design, $expected, $message, $changes) {
            // Kunci baris dan baca ulang status, supaya dua keputusan bersamaan tidak sama-sama lolos.
            $locked = Design::whereKey($design->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== $expected) {
                throw ValidationException::withMessages(['status' => $message]);
            }

            $locked->forceFill($changes)->save();

            return $design->refresh();
        });
    }

    /**
     * @return Builder<Design>
     */
    private function searchQuery(?string $search): Builder
    {
        $search = trim((string) $search);

        return Design::query()->when($search !== '', function (Builder $query) use ($search) {
            $pattern = LikePattern::contains($search);
            $escape = LikePattern::ESCAPE_CHAR;

            $query->where(function (Builder $query) use ($pattern, $escape) {
                $query->whereRaw("designs.title LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('architectProfile.user', fn (Builder $user) => $user
                        ->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]));
            });
        });
    }
}
