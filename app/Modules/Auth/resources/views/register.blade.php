@extends('shared::layouts.auth')

@section('title', 'Daftar Akun')
@section('hero_title', 'Bergabung dengan Teman Arsitek')
@section('hero_text', 'Calon klien bisa menemukan arsitek terverifikasi. Arsitek bisa memamerkan karyanya ke lebih banyak orang.')

@php
  use App\Modules\Shared\Enums\UserRole;

  $roleIcons = [UserRole::Client->value => 'user', UserRole::Architect->value => 'ruler'];
@endphp

@section('content')
  <h1 class="auth-title">Buat akun baru</h1>
  <p class="auth-subtitle">Isi data di bawah. Hanya butuh satu menit.</p>

  @error('throttle')
    <x-alert type="error" class="page-flash"><x-icon name="alert" /><span>{{ $message }}</span></x-alert>
  @enderror

  <form method="POST" action="{{ route('register.store') }}" class="auth-form" novalidate>
    @csrf

    <fieldset class="role-cards">
      <legend class="form-label" style="grid-column: 1 / -1; margin-bottom: 8px">Daftar sebagai<span class="form-required" aria-hidden="true">*</span></legend>
      @foreach (UserRole::registrable() as $role)
        <label class="role-card">
          <input type="radio" name="role" value="{{ $role->value }}" @checked(old('role') === $role->value) required>
          <x-icon :name="$roleIcons[$role->value]" />
          <span class="role-card__title">{{ $role->label() }}</span>
          <span class="role-card__desc">{{ $role->registrationHint() }}</span>
        </label>
      @endforeach
      <div style="grid-column: 1 / -1"><x-form.error name="role" /></div>
    </fieldset>

    <x-form.input name="name" label="Nama lengkap" autocomplete="name" placeholder="Nama sesuai identitas" required maxlength="100" />
    <x-form.input name="email" label="Email" type="email" autocomplete="email" placeholder="nama@email.com" required />
    <x-form.input name="password" label="Kata sandi" type="password" autocomplete="new-password" hint="Minimal 8 karakter." required />
    <x-form.input name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" required />

    <button type="submit" class="btn btn-primary btn-block">Buat Akun</button>

    <x-alert type="info"><x-icon name="info" /><span>Akun admin tidak bisa didaftarkan di sini.</span></x-alert>
  </form>

  <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
