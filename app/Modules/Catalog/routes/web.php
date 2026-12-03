<?php

use App\Modules\Catalog\Http\Controllers\Web\Admin\CategoryController;
use App\Modules\Catalog\Http\Controllers\Web\Admin\DesignModerationController;
use App\Modules\Catalog\Http\Controllers\Web\Admin\LocationController;
use App\Modules\Catalog\Http\Controllers\Web\DesignController;
use App\Modules\Catalog\Http\Controllers\Web\HomeController;
use App\Modules\Catalog\Http\Controllers\Web\PublicDesignController;
use App\Modules\Catalog\Http\Controllers\Web\ServicePackageController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', HomeController::class)->name('home');

// Gallery (dialihkan ke pencarian)
Route::permanentRedirect('/gallery', '/cari')->name('gallery');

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

Route::get('/desain/{design}', [PublicDesignController::class, 'show'])->where('design', '[0-9]{1,18}')->name('catalog.public.designs.show');

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/desain')->name('catalog.designs.')->group(function () {
    Route::get('/', [DesignController::class, 'index'])->name('index');
    Route::get('/tambah', [DesignController::class, 'create'])->name('create');
    Route::post('/', [DesignController::class, 'store'])->name('store');
    Route::get('/{design}/ubah', [DesignController::class, 'edit'])->where('design', '[0-9]{1,18}')->name('edit');
    Route::put('/{design}', [DesignController::class, 'update'])->where('design', '[0-9]{1,18}')->name('update');
    Route::delete('/{design}', [DesignController::class, 'destroy'])->where('design', '[0-9]{1,18}')->name('destroy');
});

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/layanan')->name('catalog.packages.')->group(function () {
    Route::get('/', [ServicePackageController::class, 'index'])->name('index');
    Route::get('/tambah', [ServicePackageController::class, 'create'])->name('create');
    Route::post('/', [ServicePackageController::class, 'store'])->name('store');
    Route::get('/{package}/ubah', [ServicePackageController::class, 'edit'])->where('package', '[0-9]{1,18}')->name('edit');
    Route::put('/{package}', [ServicePackageController::class, 'update'])->where('package', '[0-9]{1,18}')->name('update');
    Route::delete('/{package}', [ServicePackageController::class, 'destroy'])->where('package', '[0-9]{1,18}')->name('destroy');
});

Route::middleware(['auth', 'role:'.UserRole::Admin->value])->prefix('admin')->name('catalog.admin.')->group(function () {
    Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/kategori/{category}/ubah', [CategoryController::class, 'edit'])->where('category', '[0-9]{1,18}')->name('categories.edit');
    Route::put('/kategori/{category}', [CategoryController::class, 'update'])->where('category', '[0-9]{1,18}')->name('categories.update');
    Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->where('category', '[0-9]{1,18}')->name('categories.destroy');

    Route::get('/lokasi', [LocationController::class, 'index'])->name('locations.index');
    Route::post('/lokasi', [LocationController::class, 'store'])->name('locations.store');
    Route::get('/lokasi/{location}/ubah', [LocationController::class, 'edit'])->where('location', '[0-9]{1,18}')->name('locations.edit');
    Route::put('/lokasi/{location}', [LocationController::class, 'update'])->where('location', '[0-9]{1,18}')->name('locations.update');
    Route::delete('/lokasi/{location}', [LocationController::class, 'destroy'])->where('location', '[0-9]{1,18}')->name('locations.destroy');

    Route::get('/desain', [DesignModerationController::class, 'index'])->name('designs.index');
    Route::get('/desain/{design}', [DesignModerationController::class, 'show'])->where('design', '[0-9]{1,18}')->name('designs.show');
    Route::post('/desain/{design}/sembunyikan', [DesignModerationController::class, 'hide'])->where('design', '[0-9]{1,18}')->name('designs.hide');
    Route::post('/desain/{design}/pulihkan', [DesignModerationController::class, 'restore'])->where('design', '[0-9]{1,18}')->name('designs.restore');
});
