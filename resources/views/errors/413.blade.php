@extends('shared::layouts.app')

@section('title', 'Berkas terlalu besar')

@section('content')
  <section style="max-width: 600px; margin: 60px auto; padding: 0 16px; text-align: center;">
    <h1>Berkas terlalu besar</h1>
    <p style="margin: 16px 0;">Ukuran total berkas terlalu besar. Kurangi jumlah atau ukuran foto.</p>
    <a href="{{ url()->previous() }}">Kembali</a>
    &middot;
    <a href="{{ route('home') }}">Beranda</a>
  </section>
@endsection
