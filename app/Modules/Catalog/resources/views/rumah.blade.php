@extends('shared::layouts.app')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/Rumah.css') }}">
@endpush

@section('title', 'Rumah')

@section('content')
  <section style="padding:60px 20px; text-align:center;">
    <h1>Rumah (3D)</h1>
    <p>Konten rumah akan ditampilkan di sini.</p>
  </section>
@endsection
