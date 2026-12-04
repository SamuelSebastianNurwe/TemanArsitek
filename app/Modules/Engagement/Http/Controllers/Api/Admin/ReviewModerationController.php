<?php

namespace App\Modules\Engagement\Http\Controllers\Api\Admin;

use App\Modules\Engagement\Http\Requests\AdminReviewIndexRequest;
use App\Modules\Engagement\Http\Requests\HideReviewRequest;
use App\Modules\Engagement\Http\Resources\AdminReviewResource;
use App\Modules\Engagement\Models\Review;
use App\Modules\Engagement\Services\ReviewModerationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewModerationController extends Controller
{
    public function __construct(private readonly ReviewModerationService $moderationService) {}

    public function index(AdminReviewIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->moderationService->paginateForAdmin($request->search(), $request->status(), $request->rating());

        return AdminReviewResource::collection($items)->additional(['message' => 'OK']);
    }

    public function hide(HideReviewRequest $request, int $id): JsonResponse
    {
        $review = $this->moderationService->hide($this->moderationService->find($id), $request->user(), $request->reason());

        return $this->respond('Ulasan disembunyikan.', $review);
    }

    public function restore(int $id): JsonResponse
    {
        $review = $this->moderationService->restore($this->moderationService->find($id));

        return $this->respond('Ulasan dipulihkan.', $review);
    }

    private function respond(string $message, Review $review): JsonResponse
    {
        $review->load(['client', 'architectProfile.user']);

        return response()->json(['message' => $message, 'data' => new AdminReviewResource($review)]);
    }
}
