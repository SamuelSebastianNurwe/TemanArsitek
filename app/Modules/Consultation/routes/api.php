<?php

use App\Modules\Consultation\Http\Controllers\Api\ConsultationController;
use App\Modules\Consultation\Http\Controllers\Api\QuickQuestionController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/consultation')->group(function () {
    Route::middleware(['auth.token', 'role:'.UserRole::Client->value])->group(function () {
        Route::get('quick-questions/quota', [QuickQuestionController::class, 'quota']);
        Route::post('quick-questions', [QuickQuestionController::class, 'store']);

        Route::get('consultations', [ConsultationController::class, 'index']);
        Route::post('consultations', [ConsultationController::class, 'store']);
        Route::post('consultations/{consultation}/cancel', [ConsultationController::class, 'cancel'])
            ->where('consultation', '[0-9]{1,18}');
    });
});
