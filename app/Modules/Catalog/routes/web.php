<?php

use App\Modules\Catalog\Http\Controllers\Web\DesignController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', function () {
    return view('catalog::home');
})->name('home');

// Gallery
Route::get('/gallery', function () {
    return view('catalog::gallery');
})->name('gallery');

// Rumah (3D Gambar)
Route::get('/rumah', function () {
    return view('catalog::rumah');
})->name('rumah');

// Desain Interior
Route::get('/desaininterior', function () {
    return view('catalog::desaininterior');
})->name('desaininterior');

// Denah
Route::get('/denah', function () {
    return view('catalog::denah');
})->name('denah');

// Tentang Kami
Route::get('/tentangkami', function () {
    return view('catalog::tentangkami');
})->name('tentangkami');

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/desain')->name('catalog.designs.')->group(function () {
    Route::get('/', [DesignController::class, 'index'])->name('index');
    Route::get('/tambah', [DesignController::class, 'create'])->name('create');
    Route::post('/', [DesignController::class, 'store'])->name('store');
    Route::get('/{design}/ubah', [DesignController::class, 'edit'])->whereNumber('design')->name('edit');
    Route::put('/{design}', [DesignController::class, 'update'])->whereNumber('design')->name('update');
    Route::delete('/{design}', [DesignController::class, 'destroy'])->whereNumber('design')->name('destroy');
});
