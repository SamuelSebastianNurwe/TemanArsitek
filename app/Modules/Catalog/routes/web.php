<?php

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
