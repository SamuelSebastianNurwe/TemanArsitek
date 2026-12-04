<?php

use App\Modules\Engagement\Http\Controllers\Web\FavoriteController;
use App\Modules\Engagement\Http\Controllers\Web\PublicReviewController;
use App\Modules\Engagement\Http\Controllers\Web\ReviewController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Client->value])->prefix('favorit')->name('engagement.favorites.')->group(function () {
    Route::get('/', [FavoriteController::class, 'index'])->name('index');

    Route::post('/desain/{design}', [FavoriteController::class, 'storeDesign'])
        ->where('design', '[0-9]{1,18}')->name('designs.store');
    Route::delete('/desain/{design}', [FavoriteController::class, 'destroyDesign'])
        ->where('design', '[0-9]{1,18}')->name('designs.destroy');

    Route::post('/arsitek/{architectProfile}', [FavoriteController::class, 'storeArchitect'])
        ->where('architectProfile', '[0-9]{1,18}')->name('architects.store');
    Route::delete('/arsitek/{architectProfile}', [FavoriteController::class, 'destroyArchitect'])
        ->where('architectProfile', '[0-9]{1,18}')->name('architects.destroy');
});

Route::get('/arsitek/{architectProfile}/ulasan', [PublicReviewController::class, 'index'])
    ->where('architectProfile', '[0-9]{1,18}')->name('engagement.reviews.index');

Route::middleware(['auth', 'role:'.UserRole::Client->value])->prefix('arsitek/{architectProfile}/ulasan')->name('engagement.reviews.')->group(function () {
    Route::get('/tulis', [ReviewController::class, 'edit'])
        ->where('architectProfile', '[0-9]{1,18}')->name('edit');
    Route::put('/', [ReviewController::class, 'save'])
        ->where('architectProfile', '[0-9]{1,18}')->name('save');
});
