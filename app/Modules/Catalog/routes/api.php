<?php

use App\Modules\Catalog\Http\Controllers\Api\Admin\CategoryController;
use App\Modules\Catalog\Http\Controllers\Api\Admin\DesignModerationController;
use App\Modules\Catalog\Http\Controllers\Api\Admin\LocationController;
use App\Modules\Catalog\Http\Controllers\Api\DesignController;
use App\Modules\Catalog\Http\Controllers\Api\PublicCatalogController;
use App\Modules\Catalog\Http\Controllers\Api\ReferenceDataController;
use App\Modules\Catalog\Http\Controllers\Api\ServicePackageController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/catalog')->group(function () {
    Route::get('locations', [ReferenceDataController::class, 'locations']);
    Route::get('categories', [ReferenceDataController::class, 'categories']);
    Route::get('designs/{design}', [PublicCatalogController::class, 'show'])->whereNumber('design');
    Route::get('architects/{architectProfile}/packages', [PublicCatalogController::class, 'packages'])->whereNumber('architectProfile');

    Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->group(function () {
        Route::get('me/designs', [DesignController::class, 'index']);
        Route::post('me/designs', [DesignController::class, 'store']);
        Route::get('me/designs/{design}', [DesignController::class, 'show'])->whereNumber('design');
        // Multipart: kirim POST + _method=PUT (PHP tidak mem-parse multipart pada PUT).
        Route::put('me/designs/{design}', [DesignController::class, 'update'])->whereNumber('design');
        Route::delete('me/designs/{design}', [DesignController::class, 'destroy'])->whereNumber('design');

        Route::get('me/packages', [ServicePackageController::class, 'index']);
        Route::post('me/packages', [ServicePackageController::class, 'store']);
        Route::get('me/packages/{package}', [ServicePackageController::class, 'show'])->whereNumber('package');
        Route::put('me/packages/{package}', [ServicePackageController::class, 'update'])->whereNumber('package');
        Route::delete('me/packages/{package}', [ServicePackageController::class, 'destroy'])->whereNumber('package');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->prefix('admin')->group(function () {
        Route::get('categories', [CategoryController::class, 'index']);
        Route::post('categories', [CategoryController::class, 'store']);
        Route::put('categories/{category}', [CategoryController::class, 'update'])->whereNumber('category');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->whereNumber('category');

        Route::get('locations', [LocationController::class, 'index']);
        Route::post('locations', [LocationController::class, 'store']);
        Route::put('locations/{location}', [LocationController::class, 'update'])->whereNumber('location');
        Route::delete('locations/{location}', [LocationController::class, 'destroy'])->whereNumber('location');

        Route::get('designs', [DesignModerationController::class, 'index']);
        Route::get('designs/{design}', [DesignModerationController::class, 'show'])->whereNumber('design');
        Route::post('designs/{design}/hide', [DesignModerationController::class, 'hide'])->whereNumber('design');
        Route::post('designs/{design}/restore', [DesignModerationController::class, 'restore'])->whereNumber('design');
    });
});
