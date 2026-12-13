<?php

use App\Modules\Consultation\Http\Controllers\Web\Admin\ConsultationController as AdminConsultationController;
use App\Modules\Consultation\Http\Controllers\Web\ArchitectConsultationController;
use App\Modules\Consultation\Http\Controllers\Web\ChatController;
use App\Modules\Consultation\Http\Controllers\Web\ChatWidgetController;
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
    Route::post('/konsultasi/{consultation}/selesaikan', [ClientConsultationController::class, 'complete'])
        ->where('consultation', '[0-9]{1,18}')->name('consultation.client.complete');
});

Route::middleware(['auth', 'role:'.UserRole::Client->value.','.UserRole::Architect->value])->group(function () {
    Route::get('/konsultasi/obrolan', [ChatWidgetController::class, 'index'])->name('consultation.widget.index');
    Route::get('/konsultasi/{consultation}', [ChatController::class, 'show'])
        ->where('consultation', '[0-9]{1,18}')->name('consultation.show');
    Route::get('/konsultasi/{consultation}/pesan', [ChatController::class, 'messages'])
        ->where('consultation', '[0-9]{1,18}')->name('consultation.messages.index');
    Route::post('/konsultasi/{consultation}/pesan', [ChatController::class, 'store'])
        ->where('consultation', '[0-9]{1,18}')->name('consultation.messages.store');
    Route::get('/konsultasi/{consultation}/pesan/{message}/lampiran', [ChatController::class, 'attachment'])
        ->where(['consultation' => '[0-9]{1,18}', 'message' => '[0-9]{1,18}'])->name('consultation.messages.attachment');
});

Route::middleware(['auth', 'role:'.UserRole::Admin->value])->prefix('admin/konsultasi')->name('consultation.admin.')->group(function () {
    Route::get('/', [AdminConsultationController::class, 'index'])->name('index');
});

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/konsultasi')->name('consultation.architect.')->group(function () {
    Route::get('/', [ArchitectConsultationController::class, 'index'])->name('index');
    Route::post('/{consultation}/terima', [ArchitectConsultationController::class, 'accept'])
        ->where('consultation', '[0-9]{1,18}')->name('accept');
    Route::post('/{consultation}/tolak', [ArchitectConsultationController::class, 'reject'])
        ->where('consultation', '[0-9]{1,18}')->name('reject');
});
