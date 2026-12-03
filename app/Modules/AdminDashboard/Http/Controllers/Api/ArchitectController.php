<?php

namespace App\Modules\AdminDashboard\Http\Controllers\Api;

use App\Modules\AdminDashboard\Http\Requests\ArchitectIndexRequest;
use App\Modules\AdminDashboard\Http\Requests\RejectArchitectRequest;
use App\Modules\Architect\Http\Resources\ArchitectProfileResource;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\VerificationService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ArchitectController extends Controller
{
    public function __construct(private readonly VerificationService $verificationService) {}

    public function index(ArchitectIndexRequest $request): AnonymousResourceCollection
    {
        $profiles = $this->verificationService->paginateForAdmin($request->search(), $request->status());

        return ArchitectProfileResource::collection($profiles)->additional(['message' => 'OK']);
    }

    public function show(ArchitectProfile $architectProfile): JsonResponse
    {
        return $this->respond('OK', $architectProfile);
    }

    public function approve(Request $request, ArchitectProfile $architectProfile): JsonResponse
    {
        $profile = $this->verificationService->approve($architectProfile, $request->user());

        return $this->respond('Profil arsitek disetujui.', $profile);
    }

    public function reject(RejectArchitectRequest $request, ArchitectProfile $architectProfile): JsonResponse
    {
        $profile = $this->verificationService->reject($architectProfile, $request->user(), $request->validated('reason'));

        return $this->respond('Profil arsitek ditolak.', $profile);
    }

    private function respond(string $message, ArchitectProfile $profile): JsonResponse
    {
        $profile->load(['user', 'location', 'latestRejection', 'verificationLogs.admin']);

        return response()->json(['message' => $message, 'data' => new ArchitectProfileResource($profile)]);
    }
}
