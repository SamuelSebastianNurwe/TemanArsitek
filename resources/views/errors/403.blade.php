@extends('shared::layouts.app')

@section('title', 'Akses ditolak')

@section('content')
  <section style="max-width: 600px; margin: 60px auto; padding: 0 16px; text-align: center;">
    <h1>Akses ditolak</h1>
    <p style="margin: 16px 0;">{{ $exception->getMessage() ?: 'Anda tidak memiliki akses ke fitur ini.' }}</p>
    <a href="{{ route('home') }}">Kembali ke beranda</a>
  </section>
@endsection
