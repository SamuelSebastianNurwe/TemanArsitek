<?php

use App\Modules\AdminDashboard\Http\Controllers\Web\ArchitectController as AdminArchitectController;
use App\Modules\AdminDashboard\Http\Controllers\Web\DashboardController;
use App\Modules\AdminDashboard\Http\Controllers\Web\PortfolioReviewController;
use App\Modules\AdminDashboard\Http\Controllers\Web\UserController as AdminUserController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::middleware('role:'.UserRole::Admin->value)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users');
        Route::patch('/pengguna/{user}/status', [AdminUserController::class, 'updateStatus'])->where('user', '[0-9]{1,18}')->name('users.status');
        Route::get('/arsitek', [AdminArchitectController::class, 'index'])->name('architects');
        Route::get('/arsitek/{architectProfile}', [AdminArchitectController::class, 'show'])->where('architectProfile', '[0-9]{1,18}')->name('architects.show');
        Route::post('/arsitek/{architectProfile}/setujui', [AdminArchitectController::class, 'approve'])->where('architectProfile', '[0-9]{1,18}')->name('architects.approve');
        Route::post('/arsitek/{architectProfile}/tolak', [AdminArchitectController::class, 'reject'])->where('architectProfile', '[0-9]{1,18}')->name('architects.reject');
    });

    Route::middleware('role:'.UserRole::Admin->value)->prefix('admin/portofolio')->name('admin-dashboard.portfolios.')->group(function () {
        Route::get('/', [PortfolioReviewController::class, 'index'])->name('index');
        Route::get('/{portfolio}', [PortfolioReviewController::class, 'show'])->where('portfolio', '[0-9]{1,18}')->name('show');
        Route::post('/{portfolio}/setujui', [PortfolioReviewController::class, 'approve'])->where('portfolio', '[0-9]{1,18}')->name('approve');
        Route::post('/{portfolio}/tolak', [PortfolioReviewController::class, 'reject'])->where('portfolio', '[0-9]{1,18}')->name('reject');
    });
});
