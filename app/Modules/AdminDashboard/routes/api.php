<?php

use App\Modules\AdminDashboard\Http\Controllers\Api\ArchitectController as AdminArchitectController;
use App\Modules\AdminDashboard\Http\Controllers\Api\DashboardController;
use App\Modules\AdminDashboard\Http\Controllers\Api\PortfolioReviewController as AdminPortfolioReviewController;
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

Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->prefix('v1/admin-dashboard')->group(function () {
    Route::get('stats', [DashboardController::class, 'stats']);

    Route::get('portfolios', [AdminPortfolioReviewController::class, 'index']);
    Route::get('portfolios/{portfolio}', [AdminPortfolioReviewController::class, 'show'])->whereNumber('portfolio');
    Route::post('portfolios/{portfolio}/approve', [AdminPortfolioReviewController::class, 'approve'])->whereNumber('portfolio');
    Route::post('portfolios/{portfolio}/reject', [AdminPortfolioReviewController::class, 'reject'])->whereNumber('portfolio');
});
