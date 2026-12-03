<?php

use App\Modules\AdminDashboard\Http\Controllers\Web\ArchitectController as AdminArchitectController;
use App\Modules\AdminDashboard\Http\Controllers\Web\UserController as AdminUserController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:'.UserRole::Admin->value)->prefix('admin')->name('admin.')->group(function () {
        Route::view('/dashboard', 'admin-dashboard::dashboard')->name('dashboard');
        Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users');
        Route::patch('/pengguna/{user}/status', [AdminUserController::class, 'updateStatus'])->whereNumber('user')->name('users.status');
        Route::get('/arsitek', [AdminArchitectController::class, 'index'])->name('architects');
        Route::get('/arsitek/{architectProfile}', [AdminArchitectController::class, 'show'])->whereNumber('architectProfile')->name('architects.show');
        Route::post('/arsitek/{architectProfile}/setujui', [AdminArchitectController::class, 'approve'])->whereNumber('architectProfile')->name('architects.approve');
        Route::post('/arsitek/{architectProfile}/tolak', [AdminArchitectController::class, 'reject'])->whereNumber('architectProfile')->name('architects.reject');
        Route::view('/portofolio', 'admin-dashboard::portofolio')->name('portfolios');
    });
});
