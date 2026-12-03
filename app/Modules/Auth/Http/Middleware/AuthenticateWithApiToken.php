<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateWithApiToken
{
    public function __construct(private readonly AuthService $authService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();
        $user = $plainToken ? $this->authService->findUserByApiToken($plainToken) : null;

        if (! $user) {
            return response()->json(['message' => 'Anda belum masuk.'], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->isActive()) {
            $this->authService->revokeApiToken($user);

            return response()->json(['message' => 'Akun Anda dinonaktifkan.'], Response::HTTP_FORBIDDEN);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
