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

Route::get('/desain/{design}', [PublicDesignController::class, 'show'])->whereNumber('design')->name('catalog.public.designs.show');

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/desain')->name('catalog.designs.')->group(function () {
    Route::get('/', [DesignController::class, 'index'])->name('index');
    Route::get('/tambah', [DesignController::class, 'create'])->name('create');
    Route::post('/', [DesignController::class, 'store'])->name('store');
    Route::get('/{design}/ubah', [DesignController::class, 'edit'])->whereNumber('design')->name('edit');
    Route::put('/{design}', [DesignController::class, 'update'])->whereNumber('design')->name('update');
    Route::delete('/{design}', [DesignController::class, 'destroy'])->whereNumber('design')->name('destroy');
});

Route::middleware(['auth', 'role:'.UserRole::Architect->value])->prefix('arsitek/layanan')->name('catalog.packages.')->group(function () {
    Route::get('/', [ServicePackageController::class, 'index'])->name('index');
    Route::get('/tambah', [ServicePackageController::class, 'create'])->name('create');
    Route::post('/', [ServicePackageController::class, 'store'])->name('store');
    Route::get('/{package}/ubah', [ServicePackageController::class, 'edit'])->whereNumber('package')->name('edit');
    Route::put('/{package}', [ServicePackageController::class, 'update'])->whereNumber('package')->name('update');
    Route::delete('/{package}', [ServicePackageController::class, 'destroy'])->whereNumber('package')->name('destroy');
});

Route::middleware(['auth', 'role:'.UserRole::Admin->value])->prefix('admin')->name('catalog.admin.')->group(function () {
    Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/kategori/{category}/ubah', [CategoryController::class, 'edit'])->whereNumber('category')->name('categories.edit');
    Route::put('/kategori/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
    Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');

    Route::get('/lokasi', [LocationController::class, 'index'])->name('locations.index');
    Route::post('/lokasi', [LocationController::class, 'store'])->name('locations.store');
    Route::get('/lokasi/{location}/ubah', [LocationController::class, 'edit'])->whereNumber('location')->name('locations.edit');
    Route::put('/lokasi/{location}', [LocationController::class, 'update'])->whereNumber('location')->name('locations.update');
    Route::delete('/lokasi/{location}', [LocationController::class, 'destroy'])->whereNumber('location')->name('locations.destroy');

    Route::get('/desain', [DesignModerationController::class, 'index'])->name('designs.index');
    Route::get('/desain/{design}', [DesignModerationController::class, 'show'])->whereNumber('design')->name('designs.show');
    Route::post('/desain/{design}/sembunyikan', [DesignModerationController::class, 'hide'])->whereNumber('design')->name('designs.hide');
    Route::post('/desain/{design}/pulihkan', [DesignModerationController::class, 'restore'])->whereNumber('design')->name('designs.restore');
});
