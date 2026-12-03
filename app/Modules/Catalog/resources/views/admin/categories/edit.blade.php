@extends('shared::layouts.admin')

@section('title', 'Ubah Kategori')
@section('page_title', 'Ubah Kategori')
@section('page_subtitle', 'Slug diperbarui otomatis bila nama berubah')

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('catalog.admin.categories.index') }}">Kategori</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $category->name }}</span>
  </nav>

  <form method="POST" action="{{ route('catalog.admin.categories.update', $category) }}" novalidate>
    @csrf
    @method('PUT')
    <section class="card">
      <div class="form-grid">
        <x-form.input name="name" label="Nama kategori" :value="$category->name" required maxlength="60" />
        <x-form.input name="description" label="Deskripsi (opsional)" :value="$category->description" maxlength="255" />
      </div>
      <div class="form-actions" style="margin-top: 24px">
        <a href="{{ route('catalog.admin.categories.index') }}" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </section>
  </form>
@endsection
