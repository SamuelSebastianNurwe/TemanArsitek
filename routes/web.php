<?php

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

Route::get('/logout', function () {
    // Handle logout logic
    session()->flush();
    return redirect()->route('home');
})->name('logout');

// Arsitek Dashboard
Route::get('/arsitek', function () {
    return view('user.arsitek.arsitek');
})->name('arsitek');
