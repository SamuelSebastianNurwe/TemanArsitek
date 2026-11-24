@extends('layouts.app')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/auth.css') }}">
@endpush

@section('title', 'Daftar Akun - Teman Arsitek')

@section('content')
  <section class="auth-page">
    <div class="auth-card">
      <h1>Daftar Akun</h1>

      <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf
        <x-form.input name="name" label="Nama" />
        <x-form.input name="email" label="Email" type="email" />
        <x-form.input name="password" label="Kata sandi" type="password" />
        <x-form.input name="password_confirmation" label="Konfirmasi kata sandi" type="password" />

        <fieldset class="role-picker">
          <legend>Daftar sebagai</legend>
          @foreach (\App\Enums\UserRole::registrable() as $role)
            @php
              $hint = $role === \App\Enums\UserRole::Client ? 'saya mencari arsitek' : 'saya ingin menampilkan karya';
            @endphp
            <label class="role-card">
              <input type="radio" name="role" value="{{ $role->value }}" @checked(old('role') === $role->value)>
              <span><strong>{{ $role->label() }}</strong>: {{ $hint }}</span>
            </label>
          @endforeach
          <x-form.error name="role" />
        </fieldset>

        <x-button class="btn-block">Daftar</x-button>
      </form>

      <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </div>
  </section>
@endsection
