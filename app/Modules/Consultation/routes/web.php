<?php

use App\Modules\Consultation\Http\Controllers\Web\QuickQuestionController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Client->value])->group(function () {
    Route::get('/tanya-singkat', [QuickQuestionController::class, 'create'])->name('consultation.quick.create');
    Route::post('/tanya-singkat', [QuickQuestionController::class, 'store'])->name('consultation.quick.store');
});
