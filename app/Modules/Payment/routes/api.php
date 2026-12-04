<?php

use App\Modules\Payment\Http\Controllers\Api\Admin\PaymentController as AdminPaymentController;
use App\Modules\Payment\Http\Controllers\Api\Admin\PayoutController as AdminPayoutController;
use App\Modules\Payment\Http\Controllers\Api\ArchitectPayoutController;
use App\Modules\Payment\Http\Controllers\Api\ClientPaymentController;
use App\Modules\Payment\Http\Controllers\Api\ProofController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/payment')->group(function () {
    Route::middleware(['auth.token', 'role:'.UserRole::Client->value])->group(function () {
        Route::get('bills', [ClientPaymentController::class, 'bills']);
        Route::get('payments', [ClientPaymentController::class, 'payments']);
        Route::post('bookings/{booking}/payments', [ClientPaymentController::class, 'storeForBooking'])
            ->where('booking', '[0-9]{1,18}');
        Route::post('consultations/{consultation}/payments', [ClientPaymentController::class, 'storeForConsultation'])
            ->where('consultation', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->prefix('admin')->group(function () {
        Route::get('payments', [AdminPaymentController::class, 'index']);
        Route::get('payments/{payment}', [AdminPaymentController::class, 'show'])
            ->where('payment', '[0-9]{1,18}');
        Route::post('payments/{payment}/verify', [AdminPaymentController::class, 'verify'])
            ->where('payment', '[0-9]{1,18}');
        Route::post('payments/{payment}/reject', [AdminPaymentController::class, 'reject'])
            ->where('payment', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->prefix('admin')->group(function () {
        Route::get('payouts', [AdminPayoutController::class, 'index']);
        Route::post('payouts/{payout}/release', [AdminPayoutController::class, 'release'])
            ->where('payout', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->group(function () {
        Route::get('payouts', [ArchitectPayoutController::class, 'index']);
    });

    Route::middleware(['auth.token', 'role:'.implode(',', [UserRole::Client->value, UserRole::Admin->value])])->group(function () {
        Route::get('payments/{payment}/proof', [ProofController::class, 'show'])
            ->where('payment', '[0-9]{1,18}');
    });
});
