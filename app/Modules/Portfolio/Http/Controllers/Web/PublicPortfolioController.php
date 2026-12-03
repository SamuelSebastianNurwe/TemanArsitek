<?php

namespace App\Modules\Portfolio\Http\Controllers\Web;

use App\Modules\Portfolio\Services\PublicPortfolioService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\View\View;

class PublicPortfolioController extends Controller
{
    public function __construct(private readonly PublicPortfolioService $portfolios) {}

    public function show(int $id): View
    {
        $portfolio = $this->portfolios->findVisible($id);

        return view('portfolio::public.show', [
            'portfolio' => $portfolio,
            'otherWorks' => $this->portfolios->otherWorks($portfolio, config('teman_arsitek.public_profile.other_works_limit')),
        ]);
    }
}
