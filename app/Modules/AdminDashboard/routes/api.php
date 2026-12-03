<?php

use App\Modules\AdminDashboard\Http\Controllers\Api\ArchitectController as AdminArchitectController;
use App\Modules\AdminDashboard\Http\Controllers\Api\UserController as AdminUserController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->prefix('admin')->group(function () {
    Route::get('ping', fn () => response()->json(['message' => 'OK']));

    Route::get('architects', [AdminArchitectController::class, 'index']);
    Route::get('architects/{architectProfile}', [AdminArchitectController::class, 'show'])->whereNumber('architectProfile');
    Route::post('architects/{architectProfile}/approve', [AdminArchitectController::class, 'approve'])->whereNumber('architectProfile');
    Route::post('architects/{architectProfile}/reject', [AdminArchitectController::class, 'reject'])->whereNumber('architectProfile');

    Route::get('users', [AdminUserController::class, 'index']);
    Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus'])->whereNumber('user');
});
