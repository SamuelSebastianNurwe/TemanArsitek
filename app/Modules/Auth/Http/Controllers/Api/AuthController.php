<?php

namespace App\Modules\Auth\Http\Controllers\Api;

use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Http\Resources\UserResource;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Shared\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated());

        return $this->tokenResponse('Registrasi berhasil.', $user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->attemptLogin($request->validated('email'), $request->validated('password'));

        return $this->tokenResponse('Berhasil masuk.', $user, 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->revokeApiToken($request->user());

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'OK',
            'data' => ['user' => new UserResource($request->user())],
        ]);
    }

    private function tokenResponse(string $message, User $user, int $status): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => [
                'user' => new UserResource($user),
                'token' => $this->authService->issueApiToken($user),
            ],
        ], $status);
    }
}
