<?php

namespace App\Modules\Architect\Http\Controllers\Api;

use App\Modules\Architect\Http\Resources\PublicArchitectResource;
use App\Modules\Architect\Services\PublicArchitectService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicProfileController extends Controller
{
    public function __construct(private readonly PublicArchitectService $architects) {}

    public function index(): AnonymousResourceCollection
    {
        return PublicArchitectResource::collection($this->architects->paginate())
            ->additional(['message' => 'OK']);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'message' => 'OK',
            'data' => new PublicArchitectResource($this->architects->findVisible($id)),
        ]);
    }
}
