@extends('layouts.app')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/auth.css') }}">
@endpush

@section('title', 'Masuk - Teman Arsitek')

@section('content')
  <section class="auth-page">
    <div class="auth-card">
      <h1>Masuk</h1>

      @if (session('status'))
        <x-alert type="success">{{ session('status') }}</x-alert>
      @endif

      <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf
        <x-form.input name="email" label="Email" type="email" />
        <x-form.input name="password" label="Kata sandi" type="password" />
        <x-button class="btn-block">Masuk</x-button>
      </form>

      <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </div>
  </section>
@endsection
