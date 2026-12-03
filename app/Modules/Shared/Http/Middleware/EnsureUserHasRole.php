<?php

namespace App\Modules\Shared\Http\Middleware;

use App\Modules\Shared\Enums\UserRole;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        $allowed = array_map(fn (string $role): UserRole => UserRole::from($role), $roles);

        abort_unless($user->hasRole(...$allowed), Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses ke fitur ini.');

        return $next($request);
    }
}
