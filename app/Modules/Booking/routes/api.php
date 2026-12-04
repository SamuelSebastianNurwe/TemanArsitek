<?php

use App\Modules\Booking\Http\Controllers\Api\BookingController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/booking')->group(function () {
    Route::middleware(['auth.token', 'role:'.UserRole::Client->value])->group(function () {
        Route::get('bookings', [BookingController::class, 'index']);
        Route::post('bookings', [BookingController::class, 'store']);
    });

    Route::middleware(['auth.token', 'role:'.implode(',', [UserRole::Client->value, UserRole::Architect->value, UserRole::Admin->value])])->group(function () {
        Route::get('bookings/{booking}', [BookingController::class, 'show'])
            ->where('booking', '[0-9]{1,18}');
    });
});
