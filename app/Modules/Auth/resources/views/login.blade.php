@extends('shared::layouts.auth')

@section('title', 'Masuk')
@section('hero_title', 'Temukan arsitek terpercaya untuk rumah impianmu')
@section('hero_text', 'Lihat profil dan karya arsitek yang sudah diverifikasi, semuanya di satu tempat.')

@section('content')
  <h1 class="auth-title">Masuk ke akunmu</h1>
  <p class="auth-subtitle">Masukkan email dan kata sandi yang kamu daftarkan.</p>

  @if (session('status'))
    <x-alert type="success" class="page-flash"><x-icon name="check" /><span>{{ session('status') }}</span></x-alert>
  @endif

  @error('email')
    <x-alert type="error" class="page-flash"><x-icon name="alert" /><span>{{ $message }}</span></x-alert>
  @enderror

  <form method="POST" action="{{ route('login.store') }}" class="auth-form" novalidate>
    @csrf
    <div class="form-group">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="contoh: rina@email.com" required @error('email') aria-invalid="true" class="is-invalid" @enderror>
    </div>
    <x-form.input name="password" label="Kata sandi" type="password" autocomplete="current-password" placeholder="Minimal 8 karakter" />
    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
  </form>

  <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
  <a href="{{ route('home') }}" class="auth-back"><x-icon name="arrow-left" size="sm" /> Kembali ke beranda</a>
@endsection
