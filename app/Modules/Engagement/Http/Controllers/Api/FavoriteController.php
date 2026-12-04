<?php

namespace App\Modules\Engagement\Http\Controllers\Api;

use App\Modules\Architect\Http\Resources\PublicArchitectResource;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Http\Resources\DesignSummaryResource;
use App\Modules\Catalog\Models\Design;
use App\Modules\Engagement\Enums\FavoriteType;
use App\Modules\Engagement\Http\Requests\FavoriteIndexRequest;
use App\Modules\Engagement\Services\FavoriteService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FavoriteController extends Controller
{
    public function __construct(private readonly FavoriteService $favorites) {}

    public function index(FavoriteIndexRequest $request): AnonymousResourceCollection
    {
        $client = $request->user();

        $collection = $request->type() === FavoriteType::Designs
            ? DesignSummaryResource::collection($this->favorites->paginateDesigns($client))
            : PublicArchitectResource::collection($this->favorites->paginateArchitects($client));

        return $collection->additional(['message' => 'OK', 'meta' => ['counts' => $this->favorites->counts($client)]]);
    }

    public function storeDesign(Request $request, int $design): JsonResponse
    {
        $target = $this->favorites->findDesign($design);
        $this->favorites->addDesign($request->user(), $target);

        return $this->state('Disimpan ke favorit.', true, $target, 201);
    }

    public function destroyDesign(Request $request, int $design): JsonResponse
    {
        $target = $this->favorites->findDesign($design);
        $this->favorites->removeDesign($request->user(), $target);

        return $this->state('Dihapus dari favorit.', false, $target);
    }

    public function storeArchitect(Request $request, int $architectProfile): JsonResponse
    {
        $target = $this->favorites->findArchitect($architectProfile);
        $this->favorites->addArchitect($request->user(), $target);

        return $this->state('Disimpan ke favorit.', true, $target, 201);
    }

    public function destroyArchitect(Request $request, int $architectProfile): JsonResponse
    {
        $target = $this->favorites->findArchitect($architectProfile);
        $this->favorites->removeArchitect($request->user(), $target);

        return $this->state('Dihapus dari favorit.', false, $target);
    }

    private function state(string $message, bool $favorited, Design|ArchitectProfile $target, int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => ['favorited' => $favorited, 'count' => $this->favorites->countFor($target)],
        ], $status);
    }
}
