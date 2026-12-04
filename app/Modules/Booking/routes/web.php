<?php

use App\Modules\Booking\Http\Controllers\Web\BookingController;
use App\Modules\Booking\Http\Controllers\Web\ClientBookingController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:'.UserRole::Client->value])->group(function () {
    Route::get('/pesanan', [ClientBookingController::class, 'index'])->name('booking.client.index');
    Route::get('/pesan/{architectProfile}', [ClientBookingController::class, 'create'])
        ->where('architectProfile', '[0-9]{1,18}')->name('booking.client.create');
    Route::post('/pesan/{architectProfile}', [ClientBookingController::class, 'store'])
        ->where('architectProfile', '[0-9]{1,18}')->name('booking.client.store');
});

Route::middleware(['auth', 'role:'.implode(',', [UserRole::Client->value, UserRole::Architect->value, UserRole::Admin->value])])->group(function () {
    Route::get('/pesanan/{booking}', [BookingController::class, 'show'])
        ->where('booking', '[0-9]{1,18}')->name('booking.show');
});
