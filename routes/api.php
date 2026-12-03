<?php

use App\Http\Controllers\Api\Admin\ArchitectController as AdminArchitectController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\Architect\ProfileController as ArchitectProfileController;
use App\Http\Controllers\Api\AuthController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth.token')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
});

Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->prefix('architect')->group(function () {
    Route::get('profile', [ArchitectProfileController::class, 'show']);
    // Multipart: kirim POST + _method=PUT (PHP tidak mem-parse multipart pada PUT).
    Route::put('profile', [ArchitectProfileController::class, 'update']);
    Route::post('profile/submit', [ArchitectProfileController::class, 'submit']);
});

Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->prefix('admin')->group(function () {
    Route::get('ping', fn () => response()->json(['message' => 'OK']));

    Route::get('architects', [AdminArchitectController::class, 'index']);
    Route::get('architects/{architectProfile}', [AdminArchitectController::class, 'show'])->whereNumber('architectProfile');
    Route::post('architects/{architectProfile}/approve', [AdminArchitectController::class, 'approve'])->whereNumber('architectProfile');
    Route::post('architects/{architectProfile}/reject', [AdminArchitectController::class, 'reject'])->whereNumber('architectProfile');

    Route::get('users', [AdminUserController::class, 'index']);
    Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus'])->whereNumber('user');
});
