@extends('shared::layouts.app')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/gallery.css') }}">
@endpush

@section('title', 'Gallery - Teman Arsitek')

@section('content')
  <section style="padding: 40px 20px;">
    <h1 style="text-align:center; margin-bottom:20px; color:#333;">Gallery Inspirasi</h1>

    <div class="gallery-container">
      <div class="gallery-item">
        <img src="{{ asset('assests/rumah.jpg') }}" alt="rumah">
        <div class="desc">Rumah Minimalis</div>
      </div>
      <div class="gallery-item">
        <img src="{{ asset('assests/rumah2.jpg') }}" alt="rumah2">
        <div class="desc">Desain Eksterior</div>
      </div>
      <div class="gallery-item">
        <img src="{{ asset('assests/rumah3.jpg') }}" alt="rumah3">
        <div class="desc">Inspirasi Modern</div>
      </div>
      <div class="gallery-item">
        <img src="{{ asset('assests/ruangtamu.jpeg') }}" alt="ruang tamu">
        <div class="desc">Ruang Tamu</div>
      </div>
      <div class="gallery-item">
        <img src="{{ asset('assests/ruangkerja.jpg') }}" alt="ruang kerja">
        <div class="desc">Ruang Kerja</div>
      </div>
      <div class="gallery-item">
        <img src="{{ asset('assests/kamartidur.png') }}" alt="kamar tidur">
        <div class="desc">Kamar Tidur</div>
      </div>
      <div class="gallery-item">
        <img src="{{ asset('assests/dapur.jpg') }}" alt="dapur">
        <div class="desc">Dapur</div>
      </div>
      <div class="gallery-item">
        <img src="{{ asset('assests/denah.jpg') }}" alt="denah">
        <div class="desc">Denah</div>
      </div>
      <div class="gallery-item">
        <img src="{{ asset('assests/orang.jpg') }}" alt="orang">
        <div class="desc">Tim</div>
      </div>
    </div>
  </section>
@endsection
