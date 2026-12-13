<?php

use App\Modules\Consultation\Http\Controllers\Api\Admin\ConsultationController as AdminConsultationController;
use App\Modules\Consultation\Http\Controllers\Api\ConsultationController;
use App\Modules\Consultation\Http\Controllers\Api\MessageController;
use App\Modules\Consultation\Http\Controllers\Api\QuickQuestionController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/consultation')->group(function () {
    Route::middleware(['auth.token', 'role:'.UserRole::Client->value])->group(function () {
        Route::get('quick-questions/quota', [QuickQuestionController::class, 'quota']);
        Route::post('quick-questions', [QuickQuestionController::class, 'store']);

        Route::post('consultations', [ConsultationController::class, 'store']);
        Route::post('consultations/{consultation}/cancel', [ConsultationController::class, 'cancel'])
            ->where('consultation', '[0-9]{1,18}');
        Route::post('consultations/{consultation}/complete', [ConsultationController::class, 'complete'])
            ->where('consultation', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Client->value.','.UserRole::Architect->value])->group(function () {
        Route::get('consultations', [ConsultationController::class, 'index']);
        Route::get('consultations/{consultation}', [ConsultationController::class, 'show'])
            ->where('consultation', '[0-9]{1,18}');
        Route::get('consultations/{consultation}/messages', [MessageController::class, 'index'])
            ->where('consultation', '[0-9]{1,18}');
        Route::post('consultations/{consultation}/messages', [MessageController::class, 'store'])
            ->where('consultation', '[0-9]{1,18}');
        Route::get('consultations/{consultation}/messages/{message}/attachment', [MessageController::class, 'attachment'])
            ->where(['consultation' => '[0-9]{1,18}', 'message' => '[0-9]{1,18}'])->name('consultation.api.messages.attachment');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->prefix('admin')->group(function () {
        Route::get('consultations', [AdminConsultationController::class, 'index']);
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->group(function () {
        Route::post('consultations/{consultation}/accept', [ConsultationController::class, 'accept'])
            ->where('consultation', '[0-9]{1,18}');
        Route::post('consultations/{consultation}/reject', [ConsultationController::class, 'reject'])
            ->where('consultation', '[0-9]{1,18}');
    });
});
