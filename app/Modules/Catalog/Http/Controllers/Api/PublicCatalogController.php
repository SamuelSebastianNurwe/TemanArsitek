<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Http\Resources\PublicDesignResource;
use App\Modules\Catalog\Http\Resources\ServicePackageResource;
use App\Modules\Catalog\Services\PublicDesignService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicCatalogController extends Controller
{
    public function __construct(private readonly PublicDesignService $designs) {}

    public function show(int $design): JsonResponse
    {
        return response()->json([
            'message' => 'OK',
            'data' => new PublicDesignResource($this->designs->findVisible($design)),
        ]);
    }

    public function packages(int $architectProfile): AnonymousResourceCollection
    {
        $profile = ArchitectProfile::query()->publiclyVisible()->findOrFail($architectProfile);

        return ServicePackageResource::collection($profile->activeServices)
            ->additional(['message' => 'OK']);
    }
}
