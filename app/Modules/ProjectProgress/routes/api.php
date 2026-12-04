<?php

use App\Modules\ProjectProgress\Http\Controllers\Api\AttachmentController;
use App\Modules\ProjectProgress\Http\Controllers\Api\ProgressController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/project-progress')->middleware('auth.token')->group(function () {
    Route::get('bookings/{booking}/updates', [ProgressController::class, 'index'])
        ->where('booking', '[0-9]{1,18}');
    Route::get('updates/{progress}/attachments/{index}', [AttachmentController::class, 'show'])
        ->where(['progress' => '[0-9]{1,18}', 'index' => '[0-9]{1,2}']);

    Route::middleware('role:'.UserRole::Architect->value)->group(function () {
        Route::post('bookings/{booking}/updates', [ProgressController::class, 'store'])
            ->where('booking', '[0-9]{1,18}');
        Route::post('bookings/{booking}/completion', [ProgressController::class, 'complete'])
            ->where('booking', '[0-9]{1,18}');
    });
});
