<?php

use App\Http\Controllers\Web\Admin\ArchitectController as AdminArchitectController;
use App\Http\Controllers\Web\Admin\UserController as AdminUserController;
use App\Http\Controllers\Web\Architect\ProfileController as ArchitectProfileController;
use App\Http\Controllers\Web\AuthController;
use App\Modules\Shared\Enums\UserRole;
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
        Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users');
        Route::patch('/pengguna/{user}/status', [AdminUserController::class, 'updateStatus'])->whereNumber('user')->name('users.status');
        Route::get('/arsitek', [AdminArchitectController::class, 'index'])->name('architects');
        Route::get('/arsitek/{architectProfile}', [AdminArchitectController::class, 'show'])->whereNumber('architectProfile')->name('architects.show');
        Route::post('/arsitek/{architectProfile}/setujui', [AdminArchitectController::class, 'approve'])->whereNumber('architectProfile')->name('architects.approve');
        Route::post('/arsitek/{architectProfile}/tolak', [AdminArchitectController::class, 'reject'])->whereNumber('architectProfile')->name('architects.reject');
        Route::view('/portofolio', 'admin.portofolio')->name('portfolios');
    });

    Route::middleware('role:'.UserRole::Architect->value)->prefix('arsitek')->name('architect.')->group(function () {
        // Tidak ada dasbor terpisah: nama route dipertahankan (kontrak iterasi 1) dan diarahkan ke Profil Saya.
        Route::redirect('/dasbor', '/arsitek/profil')->name('dashboard');
        Route::get('/profil', [ArchitectProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [ArchitectProfileController::class, 'update'])->name('profile.update');
        Route::post('/profil/ajukan', [ArchitectProfileController::class, 'submit'])->name('profile.submit');
    });
});
