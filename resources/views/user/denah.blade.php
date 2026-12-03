@extends('shared::layouts.app')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/Denah.css') }}">
@endpush

@section('title', 'Denah')

@section('content')
  <section style="padding:60px 20px; text-align:center;">
    <h1>Denah</h1>
    <p>Konten denah akan ditampilkan di sini.</p>
  </section>
@endsection
