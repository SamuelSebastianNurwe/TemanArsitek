<?php

use App\Modules\Payment\Http\Controllers\Web\Admin\PaymentController as AdminPaymentController;
use App\Modules\Payment\Http\Controllers\Web\Admin\PayoutController as AdminPayoutController;
use App\Modules\Payment\Http\Controllers\Web\ArchitectPayoutController;
use App\Modules\Payment\Http\Controllers\Web\ClientPaymentController;
use App\Modules\Payment\Http\Controllers\Web\ProofController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Client->value])->prefix('pembayaran')->name('payment.')->group(function () {
    Route::get('/', [ClientPaymentController::class, 'index'])->name('client.index');
    Route::get('/pesanan/{booking}', [ClientPaymentController::class, 'createForBooking'])
        ->where('booking', '[0-9]{1,18}')->name('bookings.create');
    Route::post('/pesanan/{booking}', [ClientPaymentController::class, 'storeForBooking'])
        ->where('booking', '[0-9]{1,18}')->name('bookings.store');
    Route::get('/konsultasi/{consultation}', [ClientPaymentController::class, 'createForConsultation'])
        ->where('consultation', '[0-9]{1,18}')->name('consultations.create');
    Route::post('/konsultasi/{consultation}', [ClientPaymentController::class, 'storeForConsultation'])
        ->where('consultation', '[0-9]{1,18}')->name('consultations.store');
});

Route::middleware(['auth', 'role:'.UserRole::Admin->value])->prefix('admin/pembayaran')->name('payment.admin.payments.')->group(function () {
    Route::get('/', [AdminPaymentController::class, 'index'])->name('index');
    Route::get('/{payment}', [AdminPaymentController::class, 'show'])
        ->where('payment', '[0-9]{1,18}')->name('show');
    Route::post('/{payment}/verifikasi', [AdminPaymentController::class, 'verify'])
        ->where('payment', '[0-9]{1,18}')->name('verify');
    Route::post('/{payment}/tolak', [AdminPaymentController::class, 'reject'])
        ->where('payment', '[0-9]{1,18}')->name('reject');
});

Route::middleware(['auth', 'role:'.UserRole::Admin->value])->prefix('admin/penyaluran-dana')->name('payment.admin.payouts.')->group(function () {
    Route::get('/', [AdminPayoutController::class, 'index'])->name('index');
    Route::post('/{payout}/salurkan', [AdminPayoutController::class, 'release'])
        ->where('payout', '[0-9]{1,18}')->name('release');
});

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/dana-saya')->name('payment.architect.payouts.')->group(function () {
    Route::get('/', [ArchitectPayoutController::class, 'index'])->name('index');
});

Route::middleware(['auth', 'role:'.implode(',', [UserRole::Client->value, UserRole::Admin->value])])->group(function () {
    Route::get('/pembayaran/bukti/{payment}', [ProofController::class, 'show'])
        ->where('payment', '[0-9]{1,18}')->name('payment.proofs.show');
});
