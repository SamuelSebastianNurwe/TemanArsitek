<?php

namespace App\Modules\Search\Http\Controllers\Web;

use App\Modules\Catalog\Contracts\CatalogFilterOptions;
use App\Modules\Search\Enums\SearchSort;
use App\Modules\Search\Enums\SearchType;
use App\Modules\Search\Http\Requests\SearchRequest;
use App\Modules\Search\Services\ArchitectSearchService;
use App\Modules\Search\Services\DesignSearchService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(
        private readonly DesignSearchService $designSearch,
        private readonly ArchitectSearchService $architectSearch,
        private readonly CatalogFilterOptions $filterOptions,
    ) {}

    public function index(SearchRequest $request): View
    {
        $criteria = $request->criteria();

        return view('search::index', [
            'criteria' => $criteria,
            'results' => $criteria->type === SearchType::Architects
                ? $this->architectSearch->search($criteria)
                : $this->designSearch->search($criteria),
            'locationsByProvince' => $this->filterOptions->locationsByProvince(),
            'categories' => $this->filterOptions->categories(),
            'sorts' => SearchSort::cases(),
            'types' => SearchType::cases(),
        ]);
    }
}
