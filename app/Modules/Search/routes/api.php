<?php

use App\Modules\Search\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/search')->group(function () {
    Route::get('designs', [SearchController::class, 'designs']);
});
