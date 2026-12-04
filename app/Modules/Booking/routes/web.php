<?php

use App\Modules\Booking\Http\Controllers\Web\Admin\BookingController as AdminBookingController;
use App\Modules\Booking\Http\Controllers\Web\ArchitectBookingController;
use App\Modules\Booking\Http\Controllers\Web\BookingController;
use App\Modules\Booking\Http\Controllers\Web\ClientBookingController;
use App\Modules\Booking\Http\Controllers\Web\DisputeController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Client->value])->group(function () {
    Route::get('/pesanan', [ClientBookingController::class, 'index'])->name('booking.client.index');
    Route::get('/pesan/{architectProfile}', [ClientBookingController::class, 'create'])
        ->where('architectProfile', '[0-9]{1,18}')->name('booking.client.create');
    Route::post('/pesan/{architectProfile}', [ClientBookingController::class, 'store'])
        ->where('architectProfile', '[0-9]{1,18}')->name('booking.client.store');
    Route::post('/pesanan/{booking}/setujui-penawaran', [ClientBookingController::class, 'acceptOffer'])
        ->where('booking', '[0-9]{1,18}')->name('booking.client.accept-offer');
    Route::post('/pesanan/{booking}/tolak-penawaran', [ClientBookingController::class, 'declineOffer'])
        ->where('booking', '[0-9]{1,18}')->name('booking.client.decline-offer');
    Route::post('/pesanan/{booking}/batalkan', [ClientBookingController::class, 'cancel'])
        ->where('booking', '[0-9]{1,18}')->name('booking.client.cancel');
    Route::post('/pesanan/{booking}/konfirmasi-selesai', [ClientBookingController::class, 'confirmCompletion'])
        ->where('booking', '[0-9]{1,18}')->name('booking.client.confirm-completion');
    Route::post('/pesanan/{booking}/minta-revisi', [ClientBookingController::class, 'requestRevision'])
        ->where('booking', '[0-9]{1,18}')->name('booking.client.request-revision');
});

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/pesanan')->name('booking.architect.')->group(function () {
    Route::get('/', [ArchitectBookingController::class, 'index'])->name('index');
    Route::post('/{booking}/penawaran', [ArchitectBookingController::class, 'sendOffer'])
        ->where('booking', '[0-9]{1,18}')->name('offer');
    Route::post('/{booking}/tolak', [ArchitectBookingController::class, 'reject'])
        ->where('booking', '[0-9]{1,18}')->name('reject');
});

Route::middleware(['auth', 'role:'.implode(',', [UserRole::Client->value, UserRole::Architect->value])])->group(function () {
    Route::post('/pesanan/{booking}/sengketa', [DisputeController::class, 'store'])
        ->where('booking', '[0-9]{1,18}')->name('booking.dispute.store');
});

Route::middleware(['auth', 'role:'.UserRole::Admin->value])->group(function () {
    Route::get('/admin/pesanan', [AdminBookingController::class, 'index'])->name('booking.admin.index');
    Route::post('/admin/pesanan/{booking}/putuskan-sengketa', [DisputeController::class, 'resolve'])
        ->where('booking', '[0-9]{1,18}')->name('booking.admin.resolve-dispute');
});

Route::middleware(['auth', 'role:'.implode(',', [UserRole::Client->value, UserRole::Architect->value, UserRole::Admin->value])])->group(function () {
    Route::get('/pesanan/{booking}', [BookingController::class, 'show'])
        ->where('booking', '[0-9]{1,18}')->name('booking.show');
});
