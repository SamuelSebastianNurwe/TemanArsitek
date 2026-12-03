<?php

namespace App\Modules\Search\Http\Controllers\Api;

use App\Modules\Architect\Http\Resources\PublicArchitectResource;
use App\Modules\Catalog\Http\Resources\DesignSummaryResource;
use App\Modules\Search\Http\Requests\SearchRequest;
use App\Modules\Search\Services\ArchitectSearchService;
use App\Modules\Search\Services\DesignSearchService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchController extends Controller
{
    public function __construct(
        private readonly DesignSearchService $designSearch,
        private readonly ArchitectSearchService $architectSearch,
    ) {}

    public function designs(SearchRequest $request): AnonymousResourceCollection
    {
        return DesignSummaryResource::collection($this->designSearch->search($request->criteria()))
            ->additional(['message' => 'OK']);
    }

    public function architects(SearchRequest $request): AnonymousResourceCollection
    {
        return PublicArchitectResource::collection($this->architectSearch->search($request->criteria()))
            ->additional(['message' => 'OK']);
    }
}
