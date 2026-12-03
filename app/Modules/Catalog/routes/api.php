<?php

use App\Modules\Catalog\Http\Controllers\Api\DesignController;
use App\Modules\Catalog\Http\Controllers\Api\ReferenceDataController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/catalog')->group(function () {
    Route::get('locations', [ReferenceDataController::class, 'locations']);
    Route::get('categories', [ReferenceDataController::class, 'categories']);

    Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->group(function () {
        Route::get('designs', [DesignController::class, 'index']);
        Route::post('designs', [DesignController::class, 'store']);
        Route::get('designs/{design}', [DesignController::class, 'show'])->whereNumber('design');
        // Multipart: kirim POST + _method=PUT (PHP tidak mem-parse multipart pada PUT).
        Route::put('designs/{design}', [DesignController::class, 'update'])->whereNumber('design');
        Route::delete('designs/{design}', [DesignController::class, 'destroy'])->whereNumber('design');
    });
});
