<?php

namespace App\Modules\Engagement\Http\Controllers\Api;

use App\Modules\Engagement\Http\Requests\SaveReviewRequest;
use App\Modules\Engagement\Http\Resources\ReviewResource;
use App\Modules\Engagement\Services\ReviewService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function save(SaveReviewRequest $request, int $architectProfile): JsonResponse
    {
        $architect = $this->reviews->findVisibleArchitect($architectProfile);

        $review = $this->reviews->save($request->user(), $architect, $request->rating(), $request->comment());
        $review->setRelation('client', $request->user());

        return response()->json([
            'message' => 'Ulasan disimpan.',
            'data' => new ReviewResource($review),
        ], $review->wasRecentlyCreated ? 201 : 200);
    }
}
