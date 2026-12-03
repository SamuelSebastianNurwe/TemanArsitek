<?php

use App\Modules\Consultation\Http\Controllers\Web\ClientConsultationController;
use App\Modules\Consultation\Http\Controllers\Web\QuickQuestionController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Client->value])->group(function () {
    Route::get('/tanya-singkat', [QuickQuestionController::class, 'create'])->name('consultation.quick.create');
    Route::post('/tanya-singkat', [QuickQuestionController::class, 'store'])->name('consultation.quick.store');

    Route::get('/konsultasi', [ClientConsultationController::class, 'index'])->name('consultation.client.index');
    Route::get('/konsultasi/ajukan/{architect}', [ClientConsultationController::class, 'create'])
        ->where('architect', '[0-9]{1,18}')->name('consultation.client.create');
    Route::post('/konsultasi/ajukan/{architect}', [ClientConsultationController::class, 'store'])
        ->where('architect', '[0-9]{1,18}')->name('consultation.client.store');
    Route::post('/konsultasi/{consultation}/batalkan', [ClientConsultationController::class, 'cancel'])
        ->where('consultation', '[0-9]{1,18}')->name('consultation.client.cancel');
});
