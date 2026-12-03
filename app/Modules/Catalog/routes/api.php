<?php

use App\Modules\Catalog\Http\Controllers\Api\ReferenceDataController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/catalog')->group(function () {
    Route::get('locations', [ReferenceDataController::class, 'locations']);
    Route::get('categories', [ReferenceDataController::class, 'categories']);
});
