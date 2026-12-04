<?php

use App\Modules\Booking\Http\Controllers\Api\BookingController;
use App\Modules\Booking\Http\Controllers\Api\DisputeController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/booking')->group(function () {
    Route::middleware(['auth.token', 'role:'.UserRole::Client->value])->group(function () {
        Route::post('bookings', [BookingController::class, 'store']);
        Route::post('bookings/{booking}/accept-offer', [BookingController::class, 'acceptOffer'])
            ->where('booking', '[0-9]{1,18}');
        Route::post('bookings/{booking}/decline-offer', [BookingController::class, 'declineOffer'])
            ->where('booking', '[0-9]{1,18}');
        Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])
            ->where('booking', '[0-9]{1,18}');
        Route::post('bookings/{booking}/confirm-completion', [BookingController::class, 'confirmCompletion'])
            ->where('booking', '[0-9]{1,18}');
        Route::post('bookings/{booking}/request-revision', [BookingController::class, 'requestRevision'])
            ->where('booking', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Architect->value])->group(function () {
        Route::post('bookings/{booking}/accept', [BookingController::class, 'accept'])
            ->where('booking', '[0-9]{1,18}');
        Route::post('bookings/{booking}/reject', [BookingController::class, 'reject'])
            ->where('booking', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.implode(',', [UserRole::Client->value, UserRole::Architect->value, UserRole::Admin->value])])->group(function () {
        Route::get('bookings', [BookingController::class, 'index']);
    });

    Route::middleware(['auth.token', 'role:'.implode(',', [UserRole::Client->value, UserRole::Architect->value])])->group(function () {
        Route::post('bookings/{booking}/disputes', [DisputeController::class, 'store'])
            ->where('booking', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.UserRole::Admin->value])->group(function () {
        Route::post('admin/bookings/{booking}/resolve-dispute', [DisputeController::class, 'resolve'])
            ->where('booking', '[0-9]{1,18}');
    });

    Route::middleware(['auth.token', 'role:'.implode(',', [UserRole::Client->value, UserRole::Architect->value, UserRole::Admin->value])])->group(function () {
        Route::get('bookings/{booking}', [BookingController::class, 'show'])
            ->where('booking', '[0-9]{1,18}');
    });
});
