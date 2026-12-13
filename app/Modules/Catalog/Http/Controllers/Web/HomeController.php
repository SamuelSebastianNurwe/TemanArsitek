<?php

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Modules\Catalog\Contracts\CatalogFilterOptions;
use App\Modules\Catalog\Services\PublicDesignService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly PublicDesignService $designs,
        private readonly CatalogFilterOptions $filterOptions,
    ) {}

    public function __invoke(): View
    {
        return view('catalog::home', [
            'latestDesigns' => $this->designs->latest(config('teman_arsitek.catalog.home_latest_designs')),
            'categories' => $this->designs->categoriesWithCounts(),
            'locationsByProvince' => $this->filterOptions->locationsByProvince(),
            'architectCount' => $this->designs->visibleArchitectCount(),
        ]);
    }
}
