<?php

namespace App\Modules\Auth\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AccountInactiveException extends Exception
{
    public function __construct(string $message = 'Akun Anda dinonaktifkan.')
    {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], Response::HTTP_FORBIDDEN);
        }

        return back()->withErrors(['email' => $this->getMessage()])->onlyInput('email');
    }
}
