<?php

use App\Modules\Portfolio\Http\Controllers\Web\PortfolioController;
use App\Modules\Portfolio\Http\Controllers\Web\PublicPortfolioController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/portofolio')->name('portfolio.')->group(function () {
    Route::get('/', [PortfolioController::class, 'index'])->name('index');
    Route::get('/tambah', [PortfolioController::class, 'create'])->name('create');
    Route::post('/', [PortfolioController::class, 'store'])->name('store');
    Route::get('/{portfolio}/ubah', [PortfolioController::class, 'edit'])->where('portfolio', '[0-9]{1,18}')->name('edit');
    Route::put('/{portfolio}', [PortfolioController::class, 'update'])->where('portfolio', '[0-9]{1,18}')->name('update');
    Route::delete('/{portfolio}', [PortfolioController::class, 'destroy'])->where('portfolio', '[0-9]{1,18}')->name('destroy');
});

Route::get('/portofolio/{portfolio}', [PublicPortfolioController::class, 'show'])->where('portfolio', '[0-9]{1,18}')->name('portfolio.public.show');
