<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Http\Requests\DesignIndexRequest;
use App\Modules\Catalog\Http\Requests\StoreDesignRequest;
use App\Modules\Catalog\Http\Requests\UpdateDesignRequest;
use App\Modules\Catalog\Http\Resources\DesignResource;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Services\DesignService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DesignController extends Controller
{
    public function __construct(private readonly DesignService $designService) {}

    public function index(DesignIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->designService->paginateForOwner($this->ownProfile($request), $request->status());

        return DesignResource::collection($items)->additional(['message' => 'OK']);
    }

    public function store(StoreDesignRequest $request): JsonResponse
    {
        $design = $this->designService->create(
            $this->ownProfile($request),
            $request->designData(),
            $request->images(),
            $request->captions(),
        );

        return $this->respond('Desain disimpan.', $design, 201);
    }

    public function show(Design $design): JsonResponse
    {
        Gate::authorize('view', $design);

        return $this->respond('OK', $design);
    }

    public function update(UpdateDesignRequest $request, Design $design): JsonResponse
    {
        $design = $this->designService->update(
            $design,
            $request->designData(),
            $request->images(),
            $request->captions(),
            $request->removeImageIds(),
        );

        return $this->respond('Desain diperbarui.', $design);
    }

    public function destroy(Design $design): JsonResponse
    {
        Gate::authorize('delete', $design);

        $this->designService->delete($design);

        return response()->json(['message' => 'Desain dihapus.']);
    }

    private function ownProfile(Request $request): ArchitectProfile
    {
        return $request->user()->architectProfile()->firstOrFail();
    }

    private function respond(string $message, Design $design, int $status = 200): JsonResponse
    {
        $design->load(['category', 'images', 'coverImage']);

        return response()->json(['message' => $message, 'data' => new DesignResource($design)], $status);
    }
}
