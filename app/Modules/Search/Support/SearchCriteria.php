<?php

namespace App\Modules\Search\Support;

use App\Modules\Search\Enums\SearchSort;
use App\Modules\Search\Enums\SearchType;

final readonly class SearchCriteria
{
    public function __construct(
        public ?string $keyword = null,
        public ?int $locationId = null,
        public ?string $categorySlug = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public SearchSort $sort = SearchSort::Newest,
        public SearchType $type = SearchType::Designs,
    ) {}

    public function hasFilters(): bool
    {
        return filled($this->keyword)
            || $this->locationId !== null
            || $this->categorySlug !== null
            || $this->minPrice !== null
            || $this->maxPrice !== null;
    }
}
