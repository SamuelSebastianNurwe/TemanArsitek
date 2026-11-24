<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
Route::get('/login', function () {
    return view('user.login');
})->name('login');

Route::post('/login', function () {
    // Handle login logic
})->name('login.store');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// Area terlindungi
Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
        Route::view('/pengguna', 'admin.manajemenuser')->name('users');
        Route::view('/arsitek', 'admin.manajemenArsitek')->name('architects');
        Route::view('/portofolio', 'admin.portofolio')->name('portfolios');
    });

    Route::middleware('role:architect')->group(function () {
        Route::view('/arsitek/dasbor', 'arsitek.dashboard')->name('architect.dashboard');
    });
});
