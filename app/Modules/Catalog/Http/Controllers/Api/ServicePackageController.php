<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Http\Requests\StoreServicePackageRequest;
use App\Modules\Catalog\Http\Resources\ServicePackageResource;
use App\Modules\Catalog\Models\ServicePackage;
use App\Modules\Catalog\Services\ServicePackageService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ServicePackageController extends Controller
{
    public function __construct(private readonly ServicePackageService $packageService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $packages = $this->packageService->listForOwner($this->ownProfile($request));

        return ServicePackageResource::collection($packages)->additional(['message' => 'OK']);
    }

    public function store(StoreServicePackageRequest $request): JsonResponse
    {
        $package = $this->packageService->create($this->ownProfile($request), $request->packageData());

        return $this->respond('Paket disimpan.', $package, 201);
    }

    public function show(ServicePackage $package): JsonResponse
    {
        Gate::authorize('view', $package);

        return $this->respond('OK', $package);
    }

    public function update(StoreServicePackageRequest $request, ServicePackage $package): JsonResponse
    {
        $package = $this->packageService->update($package, $request->packageData());

        return $this->respond('Paket diperbarui.', $package);
    }

    public function destroy(ServicePackage $package): JsonResponse
    {
        Gate::authorize('delete', $package);

        $this->packageService->delete($package);

        return response()->json(['message' => 'Paket dihapus.']);
    }

    private function ownProfile(Request $request): ArchitectProfile
    {
        return $request->user()->architectProfile()->firstOrFail();
    }

    private function respond(string $message, ServicePackage $package, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => new ServicePackageResource($package)], $status);
    }
}
