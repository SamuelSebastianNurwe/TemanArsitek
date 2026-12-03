<?php

namespace App\Modules\Portfolio\Http\Controllers\Web;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Http\Requests\PortfolioIndexRequest;
use App\Modules\Portfolio\Http\Requests\StorePortfolioRequest;
use App\Modules\Portfolio\Http\Requests\UpdatePortfolioRequest;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Services\PortfolioService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function __construct(private readonly PortfolioService $portfolioService) {}

    public function index(PortfolioIndexRequest $request): View
    {
        $owner = $this->ownProfile($request);

        return view('portfolio::index', [
            'items' => $this->portfolioService->paginateForOwner($owner, $request->status()),
            'counts' => $this->portfolioService->countForOwner($owner),
            'currentStatus' => $request->statusParam(),
            'publiclyVisible' => $owner->isPubliclyVisible(),
        ]);
    }

    public function create(): View
    {
        return view('portfolio::form', ['portfolio' => null, 'buildingTypes' => BuildingType::options()]);
    }

    public function store(StorePortfolioRequest $request): RedirectResponse
    {
        $this->portfolioService->create(
            $this->ownProfile($request),
            $request->portfolioData(),
            $request->images(),
            $request->captions(),
        );

        return redirect()->route('portfolio.index')->with('status', 'Portofolio disimpan dan menunggu tinjauan admin.');
    }

    public function edit(Portfolio $portfolio): View
    {
        Gate::authorize('update', $portfolio);

        return view('portfolio::form', [
            'portfolio' => $portfolio->load('images'),
            'buildingTypes' => BuildingType::options(),
        ]);
    }

    public function update(UpdatePortfolioRequest $request, Portfolio $portfolio): RedirectResponse
    {
        $this->portfolioService->update(
            $portfolio,
            $request->portfolioData(),
            $request->images(),
            $request->captions(),
            $request->removeImageIds(),
        );

        return redirect()->route('portfolio.index')->with('status', 'Portofolio diperbarui dan dikirim untuk ditinjau ulang.');
    }

    public function destroy(Portfolio $portfolio): RedirectResponse
    {
        Gate::authorize('delete', $portfolio);

        $this->portfolioService->delete($portfolio);

        return redirect()->route('portfolio.index')->with('status', 'Portofolio dihapus.');
    }

    private function ownProfile(Request $request): ArchitectProfile
    {
        return $request->user()->architectProfile()->firstOrFail();
    }
}
