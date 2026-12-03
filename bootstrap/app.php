<?php

use App\Modules\Auth\Http\Middleware\AuthenticateWithApiToken;
use App\Modules\Auth\Http\Middleware\EnsureAccountIsActive;
use App\Modules\Shared\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.token' => AuthenticateWithApiToken::class,
            'role' => EnsureUserHasRole::class,
            'active' => EnsureAccountIsActive::class,
        ]);

        // Akun yang dinonaktifkan admin langsung keluar di halaman web mana pun.
        $middleware->web(append: [EnsureAccountIsActive::class]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->role->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $wantsJson = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($wantsJson);

        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) use ($wantsJson) {
            $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);
            $isLogin = $request->routeIs('login.store') || $request->is('api/login');
            $message = $isLogin
                ? "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik."
                : "Terlalu banyak permintaan. Coba lagi dalam {$seconds} detik.";

            if ($wantsJson($request)) {
                return response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS, $e->getHeaders());
            }

            return $isLogin
                ? back()->withErrors(['email' => $message])->onlyInput('email')
                : back()->withErrors(['throttle' => $message]);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                return response()->json([
                    'message' => 'Data yang diberikan tidak valid.',
                    'errors' => $e->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                return response()->json(['message' => 'Anda belum masuk.'], Response::HTTP_UNAUTHORIZED);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                return response()->json(['message' => 'Data tidak ditemukan.'], Response::HTTP_NOT_FOUND);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($wantsJson) {
            $message = match ($e->getStatusCode()) {
                Response::HTTP_METHOD_NOT_ALLOWED => 'Metode tidak diizinkan.',
                419 => 'Sesi Anda telah berakhir. Silakan muat ulang halaman.',
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE => 'Ukuran total berkas terlalu besar. Kurangi jumlah atau ukuran foto.',
                Response::HTTP_INTERNAL_SERVER_ERROR => config('app.debug') ? null : 'Terjadi kesalahan pada server.',
                default => null,
            };

            if ($message !== null && $wantsJson($request)) {
                return response()->json(['message' => $message], $e->getStatusCode(), $e->getHeaders());
            }
        });
    })->create();
