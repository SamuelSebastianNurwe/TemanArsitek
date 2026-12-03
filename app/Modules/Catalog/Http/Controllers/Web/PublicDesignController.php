<?php

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Modules\Catalog\Services\PublicDesignService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\View\View;

class PublicDesignController extends Controller
{
    public function __construct(private readonly PublicDesignService $designs) {}

    public function show(int $design): View
    {
        $found = $this->designs->findVisible($design);

        return view('catalog::public.design-show', [
            'design' => $found,
            'otherDesigns' => $this->designs->otherDesigns($found, config('teman_arsitek.catalog.other_designs_limit')),
        ]);
    }
}
