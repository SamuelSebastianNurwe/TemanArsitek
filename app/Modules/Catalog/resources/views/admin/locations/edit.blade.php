@extends('shared::layouts.admin')

@section('title', 'Ubah Lokasi')
@section('page_title', 'Ubah Lokasi')
@section('page_subtitle', 'Perubahan nama tidak menyalin ke kolom kota di profil arsitek yang sudah ada')

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('catalog.admin.locations.index') }}">Lokasi</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $location->label() }}</span>
  </nav>

  <form method="POST" action="{{ route('catalog.admin.locations.update', $location) }}" novalidate>
    @csrf
    @method('PUT')
    <section class="card">
      @include('catalog::admin.locations.fields')
      <div class="form-actions" style="margin-top: 24px">
        <a href="{{ route('catalog.admin.locations.index') }}" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </section>
  </form>
@endsection
