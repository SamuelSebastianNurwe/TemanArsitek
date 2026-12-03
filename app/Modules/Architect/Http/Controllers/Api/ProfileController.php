<?php

namespace App\Modules\Architect\Http\Controllers\Api;

use App\Modules\Architect\Http\Requests\UpdateArchitectProfileRequest;
use App\Modules\Architect\Http\Resources\ArchitectProfileResource;
use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Architect\Services\ArchitectProfileService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProfileController extends Controller
{
    public function __construct(private readonly ArchitectProfileService $profileService) {}

    public function show(Request $request): JsonResponse
    {
        return $this->respond('OK', $this->ownProfile($request));
    }

    public function update(UpdateArchitectProfileRequest $request): JsonResponse
    {
        $profile = $this->ownProfile($request);
        Gate::authorize('update', $profile);

        $profile = $this->profileService->update($profile, $request->profileData(), $request->file('photo'));

        return $this->respond('Profil berhasil disimpan.', $profile);
    }

    public function submit(Request $request): JsonResponse
    {
        $profile = $this->ownProfile($request);
        Gate::authorize('submit', $profile);

        $profile = $this->profileService->submit($profile);

        return $this->respond('Profil berhasil diajukan. Admin akan meninjaunya.', $profile);
    }

    private function ownProfile(Request $request): ArchitectProfile
    {
        return $request->user()->architectProfile()->with(['user', 'location', 'latestRejection'])->firstOrFail();
    }

    private function respond(string $message, ArchitectProfile $profile): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => new ArchitectProfileResource($profile)]);
    }
}
