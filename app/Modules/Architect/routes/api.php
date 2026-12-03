<?php

use App\Modules\Architect\Http\Controllers\Api\ProfileController as ArchitectProfileController;
use App\Modules\Architect\Http\Controllers\Api\PublicProfileController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->prefix('architect')->group(function () {
    Route::get('profile', [ArchitectProfileController::class, 'show']);
    // Multipart: kirim POST + _method=PUT (PHP tidak mem-parse multipart pada PUT).
    Route::put('profile', [ArchitectProfileController::class, 'update']);
    Route::post('profile/submit', [ArchitectProfileController::class, 'submit']);
});

Route::prefix('v1/architect')->group(function () {
    Route::get('architects', [PublicProfileController::class, 'index']);
    Route::get('architects/{architectProfile}', [PublicProfileController::class, 'show'])->where('architectProfile', '[0-9]{1,18}');
});
