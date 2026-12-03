<?php

namespace App\Modules\Search\Services;

use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Services\PublicDesignService;
use App\Modules\Search\Enums\SearchSort;
use App\Modules\Search\Support\SearchCriteria;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class DesignSearchService
{
    public function __construct(private readonly PublicDesignService $publicDesigns) {}

    /**
     * @return LengthAwarePaginator<int, Design>
     */
    public function search(SearchCriteria $criteria): LengthAwarePaginator
    {
        $query = Design::query()
            ->publiclyVisible()
            ->with($this->publicDesigns->cardRelations());

        $this->applyKeyword($query, $criteria->keyword);
        $this->applyLocationAndCategory($query, $criteria);
        $this->applyPriceOverlap($query, $criteria);
        $this->applySort($query, $criteria->sort);

        return $query->paginate(config('teman_arsitek.search.per_page'))->withQueryString();
    }

    /**
     * @param  Builder<Design>  $query
     */
    private function applyKeyword(Builder $query, ?string $keyword): void
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return;
        }

        $pattern = LikePattern::contains($keyword);
        $escape = LikePattern::ESCAPE_CHAR;

        $query->where(function (Builder $match) use ($pattern, $escape): void {
            $match->whereRaw("designs.title LIKE ? ESCAPE '{$escape}'", [$pattern])
                ->orWhereRaw("designs.description LIKE ? ESCAPE '{$escape}'", [$pattern])
                ->orWhereHas('architectProfile.user', fn (Builder $user) => $user
                    ->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]));
        });
    }

    /**
     * @param  Builder<Design>  $query
     */
    private function applyLocationAndCategory(Builder $query, SearchCriteria $criteria): void
    {
        $query
            ->when($criteria->locationId !== null, fn (Builder $q) => $q
                ->whereHas('architectProfile', fn (Builder $profile) => $profile->where('location_id', $criteria->locationId)))
            ->when($criteria->categorySlug !== null, fn (Builder $q) => $q
                ->whereHas('category', fn (Builder $category) => $category->where('slug', $criteria->categorySlug)));
    }

    /**
     * Irisan rentang (P-13): desain cocok jika rentangnya beririsan dengan [min, max] pencarian.
     *
     * @param  Builder<Design>  $query
     */
    private function applyPriceOverlap(Builder $query, SearchCriteria $criteria): void
    {
        $query
            ->when($criteria->minPrice !== null, fn (Builder $q) => $q->where('designs.price_max', '>=', $criteria->minPrice))
            ->when($criteria->maxPrice !== null, fn (Builder $q) => $q->where('designs.price_min', '<=', $criteria->maxPrice));
    }

    /**
     * @param  Builder<Design>  $query
     */
    private function applySort(Builder $query, SearchSort $sort): void
    {
        match ($sort) {
            SearchSort::Newest => $query->orderByDesc('designs.published_at'),
            SearchSort::PriceAsc => $query->orderBy('designs.price_min'),
            SearchSort::PriceDesc => $query->orderByDesc('designs.price_max'),
        };

        $query->orderByDesc('designs.id');
    }
}
