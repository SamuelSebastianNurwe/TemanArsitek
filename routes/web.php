<?php

use App\Enums\UserRole;
use App\Http\Controllers\Web\AuthController;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', function () {
    return view('user.home');
})->name('home');

// Gallery
Route::get('/gallery', function () {
    return view('user.gallery');
})->name('gallery');

// Rumah (3D Gambar)
Route::get('/rumah', function () {
    return view('user.rumah');
})->name('rumah');

// Desain Interior
Route::get('/desaininterior', function () {
    return view('user.desaininterior');
})->name('desaininterior');

// Denah
Route::get('/denah', function () {
    return view('user.denah');
})->name('denah');

// Tentang Kami
Route::get('/tentangkami', function () {
    return view('user.tentangkami');
})->name('tentangkami');

// Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Area terlindungi
Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:'.UserRole::Admin->value)->prefix('admin')->name('admin.')->group(function () {
        Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
        Route::view('/pengguna', 'admin.manajemenuser')->name('users');
        Route::view('/arsitek', 'admin.manajemenArsitek')->name('architects');
        Route::view('/portofolio', 'admin.portofolio')->name('portfolios');
    });

    Route::middleware('role:'.UserRole::Architect->value)->group(function () {
        Route::view('/arsitek/dasbor', 'arsitek.dashboard')->name('architect.dashboard');
    });
});
