<?php

use App\Modules\Architect\Http\Controllers\Web\ProfileController as ArchitectProfileController;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:'.UserRole::Architect->value)->prefix('arsitek')->name('architect.')->group(function () {
        // Tidak ada dasbor terpisah: nama route dipertahankan (kontrak iterasi 1) dan diarahkan ke Profil Saya.
        Route::redirect('/dasbor', '/arsitek/profil')->name('dashboard');
        Route::get('/profil', [ArchitectProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [ArchitectProfileController::class, 'update'])->name('profile.update');
        Route::post('/profil/ajukan', [ArchitectProfileController::class, 'submit'])->name('profile.submit');
    });
});
