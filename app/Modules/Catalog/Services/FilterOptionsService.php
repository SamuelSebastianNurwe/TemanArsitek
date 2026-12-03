<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\CatalogFilterOptions;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use Illuminate\Support\Collection;

class FilterOptionsService implements CatalogFilterOptions
{
    public function locationsByProvince(): array
    {
        return Location::ordered()->get()->groupBy('province')->all();
    }

    public function categories(): Collection
    {
        return Category::orderBy('name')->get();
    }
}
