<?php

use App\Modules\Portfolio\Http\Controllers\Web\PortfolioController;
use App\Modules\Portfolio\Http\Controllers\Web\PublicPortfolioController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/portofolio')->name('portfolio.')->group(function () {
    Route::get('/', [PortfolioController::class, 'index'])->name('index');
    Route::get('/tambah', [PortfolioController::class, 'create'])->name('create');
    Route::post('/', [PortfolioController::class, 'store'])->name('store');
    Route::get('/{portfolio}/ubah', [PortfolioController::class, 'edit'])->whereNumber('portfolio')->name('edit');
    Route::put('/{portfolio}', [PortfolioController::class, 'update'])->whereNumber('portfolio')->name('update');
    Route::delete('/{portfolio}', [PortfolioController::class, 'destroy'])->whereNumber('portfolio')->name('destroy');
});

Route::get('/portofolio/{portfolio}', [PublicPortfolioController::class, 'show'])->whereNumber('portfolio')->name('portfolio.public.show');
