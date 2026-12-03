<?php

use App\Modules\Portfolio\Http\Controllers\Api\PortfolioController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->prefix('v1/portfolio')->group(function () {
    Route::get('portfolios', [PortfolioController::class, 'index']);
    Route::post('portfolios', [PortfolioController::class, 'store']);
    Route::get('portfolios/{portfolio}', [PortfolioController::class, 'show'])->whereNumber('portfolio');
    // Multipart: kirim POST + _method=PUT (PHP tidak mem-parse multipart pada PUT).
    Route::put('portfolios/{portfolio}', [PortfolioController::class, 'update'])->whereNumber('portfolio');
    Route::delete('portfolios/{portfolio}', [PortfolioController::class, 'destroy'])->whereNumber('portfolio');
});
