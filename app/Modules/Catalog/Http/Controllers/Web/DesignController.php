<?php

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Contracts\CatalogFilterOptions;
use App\Modules\Catalog\Http\Requests\DesignIndexRequest;
use App\Modules\Catalog\Http\Requests\StoreDesignRequest;
use App\Modules\Catalog\Http\Requests\UpdateDesignRequest;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Services\DesignService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DesignController extends Controller
{
    public function __construct(
        private readonly DesignService $designService,
        private readonly CatalogFilterOptions $filterOptions,
    ) {}

    public function index(DesignIndexRequest $request): View
    {
        $owner = $this->ownProfile($request);

        return view('catalog::designs.index', [
            'items' => $this->designService->paginateForOwner($owner, $request->status()),
            'counts' => $this->designService->countForOwner($owner),
            'currentStatus' => $request->statusParam(),
        ]);
    }

    public function create(): View
    {
        return view('catalog::designs.form', [
            'design' => null,
            'categories' => $this->filterOptions->categories(),
        ]);
    }

    public function store(StoreDesignRequest $request): RedirectResponse
    {
        $this->designService->create(
            $this->ownProfile($request),
            $request->designData(),
            $request->images(),
            $request->captions(),
        );

        return redirect()->route('catalog.designs.index')->with('status', 'Desain disimpan.');
    }

    public function edit(Design $design): View
    {
        Gate::authorize('update', $design);

        return view('catalog::designs.form', [
            'design' => $design->load('images'),
            'categories' => $this->filterOptions->categories(),
        ]);
    }

    public function update(UpdateDesignRequest $request, Design $design): RedirectResponse
    {
        $this->designService->update(
            $design,
            $request->designData(),
            $request->images(),
            $request->captions(),
            $request->removeImageIds(),
        );

        return redirect()->route('catalog.designs.index')->with('status', 'Desain diperbarui.');
    }

    public function destroy(Design $design): RedirectResponse
    {
        Gate::authorize('delete', $design);

        $this->designService->delete($design);

        return redirect()->route('catalog.designs.index')->with('status', 'Desain dihapus.');
    }

    private function ownProfile(Request $request): ArchitectProfile
    {
        return $request->user()->architectProfile()->firstOrFail();
    }
}
