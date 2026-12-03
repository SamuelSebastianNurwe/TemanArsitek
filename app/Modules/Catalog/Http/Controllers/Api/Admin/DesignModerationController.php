<?php

namespace App\Modules\Catalog\Http\Controllers\Api\Admin;

use App\Modules\Catalog\Http\Requests\AdminDesignIndexRequest;
use App\Modules\Catalog\Http\Requests\HideDesignRequest;
use App\Modules\Catalog\Http\Resources\AdminDesignResource;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Services\DesignModerationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DesignModerationController extends Controller
{
    public function __construct(private readonly DesignModerationService $moderationService) {}

    public function index(AdminDesignIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->moderationService->paginateForAdmin($request->search(), $request->status());

        return AdminDesignResource::collection($items)->additional(['message' => 'OK']);
    }

    public function show(Design $design): JsonResponse
    {
        return $this->respond('OK', $design);
    }

    public function hide(HideDesignRequest $request, Design $design): JsonResponse
    {
        return $this->respond('Desain disembunyikan.', $this->moderationService->hide($design, $request->user(), $request->reason()));
    }

    public function restore(Design $design): JsonResponse
    {
        return $this->respond('Desain dipulihkan.', $this->moderationService->restore($design));
    }

    private function respond(string $message, Design $design): JsonResponse
    {
        $design->load(['images', 'category', 'architectProfile.user']);

        return response()->json(['message' => $message, 'data' => new AdminDesignResource($design)]);
    }
}
