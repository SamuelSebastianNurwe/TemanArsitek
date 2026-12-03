<?php

use App\Modules\Search\Http\Controllers\Web\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/cari', [SearchController::class, 'index'])->name('search.index');
