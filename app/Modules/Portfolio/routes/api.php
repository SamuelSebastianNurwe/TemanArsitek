<?php

use App\Modules\Portfolio\Http\Controllers\Api\PortfolioController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->prefix('v1/portfolio')->group(function () {
    Route::get('portfolios', [PortfolioController::class, 'index']);
    Route::post('portfolios', [PortfolioController::class, 'store']);
    Route::get('portfolios/{portfolio}', [PortfolioController::class, 'show'])->where('portfolio', '[0-9]{1,18}');
    // Multipart: kirim POST + _method=PUT (PHP tidak mem-parse multipart pada PUT).
    Route::put('portfolios/{portfolio}', [PortfolioController::class, 'update'])->where('portfolio', '[0-9]{1,18}');
    Route::delete('portfolios/{portfolio}', [PortfolioController::class, 'destroy'])->where('portfolio', '[0-9]{1,18}');
});
