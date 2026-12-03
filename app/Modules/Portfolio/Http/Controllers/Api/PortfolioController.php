<?php

namespace App\Modules\Portfolio\Http\Controllers\Api;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Portfolio\Http\Requests\PortfolioIndexRequest;
use App\Modules\Portfolio\Http\Requests\StorePortfolioRequest;
use App\Modules\Portfolio\Http\Requests\UpdatePortfolioRequest;
use App\Modules\Portfolio\Http\Resources\PortfolioResource;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Services\PortfolioService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PortfolioController extends Controller
{
    public function __construct(private readonly PortfolioService $portfolioService) {}

    public function index(PortfolioIndexRequest $request): AnonymousResourceCollection
    {
        $items = $this->portfolioService->paginateForOwner($this->ownProfile($request), $request->status());

        return PortfolioResource::collection($items)->additional(['message' => 'OK']);
    }

    public function store(StorePortfolioRequest $request): JsonResponse
    {
        $portfolio = $this->portfolioService->create(
            $this->ownProfile($request),
            $request->portfolioData(),
            $request->images(),
            $request->captions(),
        );

        return $this->respond('Portofolio disimpan dan menunggu tinjauan admin.', $portfolio, 201);
    }

    public function show(Portfolio $portfolio): JsonResponse
    {
        Gate::authorize('view', $portfolio);

        return $this->respond('OK', $portfolio);
    }

    public function update(UpdatePortfolioRequest $request, Portfolio $portfolio): JsonResponse
    {
        $portfolio = $this->portfolioService->update(
            $portfolio,
            $request->portfolioData(),
            $request->images(),
            $request->captions(),
            $request->removeImageIds(),
        );

        return $this->respond('Portofolio diperbarui dan dikirim untuk ditinjau ulang.', $portfolio);
    }

    public function destroy(Portfolio $portfolio): JsonResponse
    {
        Gate::authorize('delete', $portfolio);

        $this->portfolioService->delete($portfolio);

        return response()->json(['message' => 'Portofolio dihapus.']);
    }

    private function ownProfile(Request $request): ArchitectProfile
    {
        return $request->user()->architectProfile()->firstOrFail();
    }

    private function respond(string $message, Portfolio $portfolio, int $status = 200): JsonResponse
    {
        $portfolio->load('images');

        return response()->json(['message' => $message, 'data' => new PortfolioResource($portfolio)], $status);
    }
}
