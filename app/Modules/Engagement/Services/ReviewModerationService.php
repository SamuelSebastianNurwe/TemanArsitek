<?php

namespace App\Modules\Engagement\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Engagement\Enums\ReviewStatus;
use App\Modules\Engagement\Models\Review;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewModerationService
{
    /**
     * @throws ValidationException ulasan tidak sedang tampil
     */
    public function hide(Review $review, User $admin, string $reason): Review
    {
        return $this->transition($review, ReviewStatus::Published, 'Hanya ulasan yang tampil yang bisa disembunyikan.', [
            'status' => ReviewStatus::Hidden,
            'hidden_reason' => $reason,
            'hidden_at' => now(),
            'hidden_by' => $admin->id,
        ]);
    }

    /**
     * @throws ValidationException ulasan tidak sedang disembunyikan
     */
    public function restore(Review $review): Review
    {
        return $this->transition($review, ReviewStatus::Hidden, 'Hanya ulasan yang disembunyikan yang bisa dipulihkan.', [
            'status' => ReviewStatus::Published,
            'hidden_reason' => null,
            'hidden_at' => null,
            'hidden_by' => null,
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, Review>
     */
    public function paginateForAdmin(?string $search, ?ReviewStatus $status, ?int $rating): LengthAwarePaginator
    {
        return $this->searchQuery($search)
            ->when($status, fn (Builder $query) => $query->withStatus($status))
            ->when($rating, fn (Builder $query) => $query->where('reviews.rating', $rating))
            ->with(['client', 'architectProfile.user', 'hider'])
            ->latest('reviews.created_at')
            ->latest('reviews.id')
            ->paginate(config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * Jumlah ulasan per status (satu query GROUP BY) + "all", untuk tab filter.
     *
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        $counts = Review::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $published = (int) ($counts[ReviewStatus::Published->value] ?? 0);
        $hidden = (int) ($counts[ReviewStatus::Hidden->value] ?? 0);

        return ['published' => $published, 'hidden' => $hidden, 'all' => $published + $hidden];
    }

    public function find(int $id): Review
    {
        return Review::query()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function transition(Review $review, ReviewStatus $expected, string $message, array $changes): Review
    {
        return DB::transaction(function () use ($review, $expected, $message, $changes) {
            // Kunci baris dan baca ulang status, supaya dua keputusan bersamaan tidak sama-sama lolos.
            $locked = Review::whereKey($review->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== $expected) {
                throw ValidationException::withMessages(['status' => $message]);
            }

            $locked->forceFill($changes)->save();

            return $review->refresh();
        });
    }

    /**
     * @return Builder<Review>
     */
    private function searchQuery(?string $search): Builder
    {
        $search = trim((string) $search);

        return Review::query()->when($search !== '', function (Builder $query) use ($search) {
            $pattern = LikePattern::contains($search);
            $escape = LikePattern::ESCAPE_CHAR;

            $query->where(function (Builder $query) use ($pattern, $escape) {
                $query->whereRaw("reviews.comment LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('client', fn (Builder $user) => $user
                        ->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]))
                    ->orWhereHas('architectProfile.user', fn (Builder $user) => $user
                        ->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]));
            });
        });
    }
}
