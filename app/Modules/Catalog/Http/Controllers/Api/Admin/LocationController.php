<?php

namespace App\Modules\Catalog\Http\Controllers\Api\Admin;

use App\Modules\Catalog\Http\Requests\AdminReferenceIndexRequest;
use App\Modules\Catalog\Http\Requests\SaveLocationRequest;
use App\Modules\Catalog\Http\Resources\LocationResource;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Services\LocationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locationService) {}

    public function index(AdminReferenceIndexRequest $request): AnonymousResourceCollection
    {
        return LocationResource::collection($this->locationService->paginateForAdmin($request->search(), $request->province()))
            ->additional(['message' => 'OK']);
    }

    public function store(SaveLocationRequest $request): JsonResponse
    {
        $location = $this->locationService->create($request->locationData());

        return $this->respond('Lokasi ditambahkan.', $location, 201);
    }

    public function update(SaveLocationRequest $request, Location $location): JsonResponse
    {
        return $this->respond('Lokasi diperbarui.', $this->locationService->update($location, $request->locationData()));
    }

    public function destroy(Location $location): JsonResponse
    {
        $this->locationService->delete($location);

        return response()->json(['message' => 'Lokasi dihapus.']);
    }

    private function respond(string $message, Location $location, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => new LocationResource($location)], $status);
    }
}
