<?php

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Http\Requests\StoreServicePackageRequest;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Catalog\Services\ServicePackageService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServicePackageController extends Controller
{
    public function __construct(private readonly ServicePackageService $packageService) {}

    public function index(Request $request): View
    {
        return view('catalog::packages.index', [
            'packages' => $this->packageService->listForOwner($this->ownProfile($request)),
        ]);
    }

    public function create(): View
    {
        return view('catalog::packages.form', ['package' => null]);
    }

    public function store(StoreServicePackageRequest $request): RedirectResponse
    {
        $this->packageService->create($this->ownProfile($request), $request->packageData());

        return redirect()->route('catalog.packages.index')->with('status', 'Paket disimpan.');
    }

    public function edit(ServicePackage $package): View
    {
        Gate::authorize('update', $package);

        return view('catalog::packages.form', ['package' => $package]);
    }

    public function update(StoreServicePackageRequest $request, ServicePackage $package): RedirectResponse
    {
        $this->packageService->update($package, $request->packageData());

        return redirect()->route('catalog.packages.index')->with('status', 'Paket diperbarui.');
    }

    public function destroy(ServicePackage $package): RedirectResponse
    {
        Gate::authorize('delete', $package);

        $this->packageService->delete($package);

        return redirect()->route('catalog.packages.index')->with('status', 'Paket dihapus.');
    }

    private function ownProfile(Request $request): ArchitectProfile
    {
        return $request->user()->architectProfile()->firstOrFail();
    }
}
