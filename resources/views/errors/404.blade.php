@extends('shared::layouts.app')

@section('title', 'Halaman tidak ditemukan')

@section('content')
  <section style="max-width: 600px; margin: 60px auto; padding: 0 16px; text-align: center;">
    <h1>Halaman tidak ditemukan</h1>
    <p style="margin: 16px 0;">Halaman yang Anda cari tidak tersedia atau sudah dipindahkan.</p>
    <a href="{{ route('home') }}">Kembali ke beranda</a>
  </section>
@endsection
