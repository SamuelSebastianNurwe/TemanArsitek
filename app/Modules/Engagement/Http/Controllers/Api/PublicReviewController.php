<?php

namespace App\Modules\Engagement\Http\Controllers\Api;

use App\Modules\Engagement\Http\Resources\ReviewResource;
use App\Modules\Engagement\Services\ReviewService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(int $architectProfile): AnonymousResourceCollection
    {
        $architect = $this->reviews->findVisibleArchitect($architectProfile);

        return ReviewResource::collection($this->reviews->paginatePublished($architect))
            ->additional([
                'message' => 'OK',
                'meta' => ['summary' => $this->reviews->summaryFor($architect)->toArray()],
            ]);
    }
}
