<?php

namespace App\Modules\AdminDashboard\Http\Controllers\Api;

use App\Modules\AdminDashboard\Http\Requests\PortfolioReviewIndexRequest;
use App\Modules\AdminDashboard\Http\Requests\RejectPortfolioRequest;
use App\Modules\Portfolio\Http\Resources\PortfolioResource;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Services\PortfolioReviewService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PortfolioReviewController extends Controller
{
    public function __construct(private readonly PortfolioReviewService $reviewService) {}

    public function index(PortfolioReviewIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->reviewService->paginateForAdmin($request->search(), $request->status());

        return PortfolioResource::collection($items)->additional(['message' => 'OK']);
    }

    public function show(Portfolio $portfolio): JsonResponse
    {
        return $this->respond('OK', $portfolio);
    }

    public function approve(Request $request, Portfolio $portfolio): JsonResponse
    {
        return $this->respond('Portofolio disetujui.', $this->reviewService->approve($portfolio, $request->user()));
    }

    public function reject(RejectPortfolioRequest $request, Portfolio $portfolio): JsonResponse
    {
        $decided = $this->reviewService->reject($portfolio, $request->user(), $request->validated('reason'));

        return $this->respond('Portofolio ditolak.', $decided);
    }

    private function respond(string $message, Portfolio $portfolio): JsonResponse
    {
        $portfolio->load(['images', 'architectProfile.user']);

        return response()->json(['message' => $message, 'data' => new PortfolioResource($portfolio)]);
    }
}
