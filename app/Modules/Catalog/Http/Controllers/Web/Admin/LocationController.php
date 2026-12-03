<?php

namespace App\Modules\Catalog\Http\Controllers\Web\Admin;

use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Http\Requests\AdminReferenceIndexRequest;
use App\Modules\Catalog\Http\Requests\SaveLocationRequest;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Services\LocationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locationService) {}

    public function index(AdminReferenceIndexRequest $request): View
    {
        return view('catalog::admin.locations.index', [
            'items' => $this->locationService->paginateForAdmin($request->search(), $request->province()),
            'provinces' => $this->locationService->provinces(),
            'types' => LocationType::cases(),
        ]);
    }

    public function store(SaveLocationRequest $request): RedirectResponse
    {
        $this->locationService->create($request->locationData());

        return redirect()->route('catalog.admin.locations.index')->with('status', 'Lokasi ditambahkan.');
    }

    public function edit(Location $location): View
    {
        return view('catalog::admin.locations.edit', ['location' => $location, 'types' => LocationType::cases()]);
    }

    public function update(SaveLocationRequest $request, Location $location): RedirectResponse
    {
        $this->locationService->update($location, $request->locationData());

        return redirect()->route('catalog.admin.locations.index')->with('status', 'Lokasi diperbarui.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        $this->locationService->delete($location);

        return redirect()->route('catalog.admin.locations.index')->with('status', 'Lokasi dihapus.');
    }
}
