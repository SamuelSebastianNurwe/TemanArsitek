<?php

namespace App\Modules\Engagement\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Auth\Models\User;
use App\Modules\Engagement\Models\Review;
use App\Modules\Engagement\Support\RatingSummary;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    public function __construct(private readonly ReviewEligibility $eligibility) {}

    /**
     * @throws ModelNotFoundException bila arsitek tidak publik
     */
    public function findVisibleArchitect(int $id): ArchitectProfile
    {
        $architect = ArchitectProfile::query()->with('user')->findOrFail($id);

        if (! $architect->isPubliclyVisible()) {
            throw (new ModelNotFoundException)->setModel(ArchitectProfile::class, [$id]);
        }

        return $architect;
    }

    public function summaryFor(ArchitectProfile $architect): RatingSummary
    {
        $counts = Review::query()
            ->published()
            ->where('architect_id', $architect->id)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating')
            ->all();

        return RatingSummary::fromCounts($counts);
    }

    /**
     * @return Collection<int, Review>
     */
    public function latestPublished(ArchitectProfile $architect, int $limit): Collection
    {
        return $this->publishedQuery($architect)->limit($limit)->get();
    }

    /**
     * @return LengthAwarePaginator<int, Review>
     */
    public function paginatePublished(ArchitectProfile $architect): LengthAwarePaginator
    {
        return $this->publishedQuery($architect)
            ->paginate(config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * @return Builder<Review>
     */
    private function publishedQuery(ArchitectProfile $architect): Builder
    {
        return Review::query()
            ->published()
            ->where('architect_id', $architect->id)
            ->with('client')
            ->latest()
            ->latest('id');
    }

    public function findFor(User $client, ArchitectProfile $architect): ?Review
    {
        return Review::query()->where('client_id', $client->id)->where('architect_id', $architect->id)->first();
    }

    /**
     * Membuat atau mengubah ulasan; status moderasi tidak disentuh (P-14).
     *
     * @throws AuthorizationException bila klien belum layak mengulas
     */
    public function save(User $client, ArchitectProfile $architect, int $rating, string $comment): Review
    {
        if (! $this->eligibility->canWrite($client, $architect)) {
            throw new AuthorizationException($this->eligibility->denyMessage());
        }

        try {
            return $this->upsert($client, $architect, $rating, $comment);
        } catch (UniqueConstraintViolationException) {
            return $this->upsert($client, $architect, $rating, $comment);
        }
    }

    private function upsert(User $client, ArchitectProfile $architect, int $rating, string $comment): Review
    {
        return DB::transaction(function () use ($client, $architect, $rating, $comment) {
            $review = Review::query()
                ->where('client_id', $client->id)
                ->where('architect_id', $architect->id)
                ->lockForUpdate()
                ->first() ?? (new Review)->forceFill(['client_id' => $client->id, 'architect_id' => $architect->id]);

            $review->fill(['rating' => $rating, 'comment' => $comment])->save();

            return $review;
        });
    }
}
