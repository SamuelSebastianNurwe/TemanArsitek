<?php

use App\Modules\ProjectProgress\Http\Controllers\Web\AttachmentController;
use App\Modules\ProjectProgress\Http\Controllers\Web\ProgressController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->group(function () {
    Route::post('/pesanan/{booking}/progres', [ProgressController::class, 'store'])
        ->where('booking', '[0-9]{1,18}')->name('project-progress.store');
    Route::post('/pesanan/{booking}/ajukan-selesai', [ProgressController::class, 'complete'])
        ->where('booking', '[0-9]{1,18}')->name('project-progress.complete');
});

Route::middleware('auth')->group(function () {
    Route::get('/progres/lampiran/{progress}/{index}', [AttachmentController::class, 'show'])
        ->where(['progress' => '[0-9]{1,18}', 'index' => '[0-9]{1,2}'])->name('project-progress.attachments.show');
});
