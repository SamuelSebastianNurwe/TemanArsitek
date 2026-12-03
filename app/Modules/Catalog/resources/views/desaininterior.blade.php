@extends('shared::layouts.app')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/di.css') }}">
@endpush

@section('title', 'Desain Interior')

@section('content')
  <main class="container">
    <h2>Desain Interior</h2>

    <div class="designer-card">
      <div class="designer-photo">
        <img src="{{ asset('assests/ruangtamu.jpeg') }}" alt="Designer Photo">
      </div>
      <div class="designer-info">
        <h2>Nama Desainer</h2>
        <p>Deskripsi singkat tentang desainer atau layanan desain interior yang disediakan. Kami menawarkan solusi tata ruang, pemilihan material, hingga visualisasi 3D.</p>

        <div class="portfolio">
          <img src="{{ asset('assests/ruangtamu.jpeg') }}" alt="port1">
          <img src="{{ asset('assests/ruangkerja.jpg') }}" alt="port2">
          <img src="{{ asset('assests/kamartidur.png') }}" alt="port3">
        </div>

        <a href="{{ Route::has('contact') ? route('contact') : '#' }}" class="consult-btn">Konsultasi dengan Desainer</a>
      </div>
    </div>

    <div class="designer-card">
      <div class="designer-photo">
        <img src="{{ asset('assests/ruangkerja.jpg') }}" alt="Designer Photo">
      </div>
      <div class="designer-info">
        <h2>Nama Desainer 2</h2>
        <p>Profil desainer kedua. Portofolio dan spesialisasi bidang desain interior tertentu seperti minimalis, scandinavian, dan modern.</p>

        <div class="portfolio">
          <img src="{{ asset('assests/ruangkerja.jpg') }}" alt="p1">
          <img src="{{ asset('assests/dapur.jpg') }}" alt="p2">
          <img src="{{ asset('assests/rumah2.jpg') }}" alt="p3">
        </div>

        <a href="{{ Route::has('contact') ? route('contact') : '#' }}" class="consult-btn">Konsultasi dengan Desainer</a>
      </div>
    </div>
  </main>
@endsection
