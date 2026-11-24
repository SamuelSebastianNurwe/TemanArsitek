<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\User;

class AuthenticateWithApiToken
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->bearerToken();
        if (! $header) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $hash = hash('sha256', $header);
        $user = User::where('api_token', $hash)->first();
        if (! $user) {
            return response()->json(['message' => 'Invalid API token'], 401);
        }

        // set the authenticated user for the request using the request resolver
        $request->setUserResolver(fn() => $user);

        // also set guard user if available
        if (function_exists('\Illuminate\Support\Facades\Auth')) {
            \Illuminate\Support\Facades\Auth::setUser($user);
        }

        return $next($request);
    }
}
