<?php

use App\Modules\Engagement\Http\Controllers\Api\Admin\ReviewModerationController;
use App\Modules\Engagement\Http\Controllers\Api\FavoriteController;
use App\Modules\Engagement\Http\Controllers\Api\PublicReviewController;
use App\Modules\Engagement\Http\Controllers\Api\ReviewController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/engagement')->group(function () {
    Route::get('architects/{architectProfile}/reviews', [PublicReviewController::class, 'index'])
        ->where('architectProfile', '[0-9]{1,18}');

    Route::middleware(['auth.token', 'role:'.UserRole::Client->value])->prefix('favorites')->group(function () {
        Route::get('/', [FavoriteController::class, 'index']);

        Route::post('designs/{design}', [FavoriteController::class, 'storeDesign'])
            ->where('design', '[0-9]{1,18}');
        Route::delete('designs/{design}', [FavoriteController::class, 'destroyDesign'])
            ->where('design', '[0-9]{1,18}');

        Route::post('architects/{architectProfile}', [FavoriteController::class, 'storeArchitect'])
            ->where('architectProfile', '[0-9]{1,18}');
        Route::delete('architects/{architectProfile}', [FavoriteController::class, 'destroyArchitect'])
            ->where('architectProfile', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->prefix('admin/reviews')->group(function () {
        Route::get('/', [ReviewModerationController::class, 'index']);
        Route::post('{id}/hide', [ReviewModerationController::class, 'hide'])->where('id', '[0-9]{1,18}');
        Route::post('{id}/restore', [ReviewModerationController::class, 'restore'])->where('id', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Client->value])->group(function () {
        Route::put('reviews/architects/{architectProfile}', [ReviewController::class, 'save'])
            ->where('architectProfile', '[0-9]{1,18}');
    });
});
