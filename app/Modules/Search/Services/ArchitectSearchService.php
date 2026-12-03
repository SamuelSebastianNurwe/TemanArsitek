<?php

namespace App\Modules\Search\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\PublicArchitectService;
use App\Modules\Search\Enums\SearchSort;
use App\Modules\Search\Support\SearchCriteria;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ArchitectSearchService
{
    public function __construct(private readonly PublicArchitectService $publicArchitects) {}

    /**
     * @return LengthAwarePaginator<int, ArchitectProfile>
     */
    public function search(SearchCriteria $criteria): LengthAwarePaginator
    {
        $query = $this->publicArchitects->cardQuery()
            ->withMin('activeServices as starting_price', 'price_min');

        $this->applyKeyword($query, $criteria->keyword);
        $this->applyLocationAndCategory($query, $criteria);
        $this->applyPriceOverlap($query, $criteria);
        $this->applySort($query, $criteria->sort);

        return $query->paginate(config('teman_arsitek.search.per_page'))->withQueryString();
    }

    /**
     * @param  Builder<ArchitectProfile>  $query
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
            $match->whereRaw("architect_profiles.specialization LIKE ? ESCAPE '{$escape}'", [$pattern])
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->whereRaw("users.name LIKE ? ESCAPE '{$escape}'", [$pattern]));
        });
    }

    /**
     * @param  Builder<ArchitectProfile>  $query
     */
    private function applyLocationAndCategory(Builder $query, SearchCriteria $criteria): void
    {
        $query
            ->when($criteria->locationId !== null, fn (Builder $q) => $q->where('architect_profiles.location_id', $criteria->locationId))
            ->when($criteria->categorySlug !== null, fn (Builder $q) => $q
                ->whereHas('publishedDesigns', fn (Builder $designs) => $designs
                    ->whereHas('category', fn (Builder $category) => $category->where('slug', $criteria->categorySlug))));
    }

    /**
     * Irisan rentang (P-13) antara [min, max] pencarian dan salah satu paket aktif.
     *
     * @param  Builder<ArchitectProfile>  $query
     */
    private function applyPriceOverlap(Builder $query, SearchCriteria $criteria): void
    {
        if ($criteria->minPrice === null && $criteria->maxPrice === null) {
            return;
        }

        $query->whereHas('activeServices', fn (Builder $services) => $services
            ->when($criteria->minPrice !== null, fn (Builder $q) => $q->whereRaw('COALESCE(services.price_max, services.price_min) >= ?', [$criteria->minPrice]))
            ->when($criteria->maxPrice !== null, fn (Builder $q) => $q->where('services.price_min', '<=', $criteria->maxPrice)));
    }

    /**
     * @param  Builder<ArchitectProfile>  $query
     */
    private function applySort(Builder $query, SearchSort $sort): void
    {
        match ($sort) {
            SearchSort::Newest => $query->orderByDesc('architect_profiles.created_at'),
            SearchSort::PriceAsc => $query->orderByRaw('starting_price IS NULL')->orderBy('starting_price'),
            SearchSort::PriceDesc => $query->orderByRaw('starting_price IS NULL')->orderByDesc('starting_price'),
        };

        $query->orderByDesc('architect_profiles.id');
    }
}
