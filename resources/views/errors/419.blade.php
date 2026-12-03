@extends('shared::layouts.app')

@section('title', 'Sesi berakhir')

@section('content')
  <section style="max-width: 600px; margin: 60px auto; padding: 0 16px; text-align: center;">
    <h1>Sesi berakhir</h1>
    <p style="margin: 16px 0;">Sesi Anda telah berakhir. Silakan muat ulang halaman atau kembali dan coba lagi.</p>
    <a href="{{ url()->previous() }}">Kembali</a>
    &middot;
    <a href="{{ route('home') }}">Beranda</a>
  </section>
@endsection
