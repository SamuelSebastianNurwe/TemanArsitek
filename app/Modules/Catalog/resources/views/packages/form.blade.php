@extends('shared::layouts.architect')

@php
  use App\Modules\Catalog\Enums\ServicePackageType;

  $isEdit = $package !== null;
  $heading = $isEdit ? 'Ubah paket' : 'Tambah paket';
  $selectedType = old('type', $package?->type?->value ?? ServicePackageType::Project->value);
  $isActive = old('is_active', $isEdit ? $package->is_active : true);
@endphp

@section('title', $heading)

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('catalog.packages.index') }}">Layanan &amp; Harga</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $heading }}</span>
  </nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $heading }}</h1>
      <p class="page-subtitle">Kolom bertanda <span class="form-required" aria-hidden="true">*</span> wajib diisi.</p>
    </div>
  </div>

  @if ($errors->any())
    <x-alert type="error" class="page-flash">
      <x-icon name="alert" />
      <span>Masih ada data yang perlu diperbaiki. Data yang sudah kamu isi tetap tersimpan di form.</span>
    </x-alert>
  @endif

  <form method="POST" action="{{ $isEdit ? route('catalog.packages.update', $package) : route('catalog.packages.store') }}" novalidate>
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    <section class="card" aria-labelledby="package-title">
      <h2 id="package-title" class="section-title" style="margin-bottom: 20px">Informasi paket</h2>
      <div class="form-grid">
        <fieldset class="fieldset-reset form-grid__full">
          <legend class="form-label">Jenis paket<span class="form-required" aria-hidden="true">*</span></legend>
          @foreach (ServicePackageType::cases() as $type)
            <label class="radio-row">
              <input type="radio" name="type" value="{{ $type->value }}" @checked($selectedType === $type->value)>
              {{ $type->label() }}
            </label>
          @endforeach
          <x-form.error name="type" />
        </fieldset>

        <div class="form-grid__full">
          <x-form.input name="name" label="Nama paket" :value="$package?->name" required maxlength="120" placeholder="mis. Desain Rumah Tinggal" />
        </div>

        <div class="form-grid__full">
          <x-form.textarea name="description" label="Deskripsi" :value="$package?->description" maxlength="1000" placeholder="Apa saja yang termasuk dalam paket ini" />
        </div>

        <x-form.input name="price_min" label="Harga" :value="$package?->price_min" required inputmode="numeric" placeholder="5.000.000" hint="Konsultasi berbayar: harga tetap per sesi. Paket proyek: harga mulai dari." />
        <x-form.input name="price_max" label="Harga maksimum (opsional)" :value="$package?->price_max" inputmode="numeric" placeholder="15.000.000" hint="Hanya untuk paket proyek. Kosongkan untuk konsultasi berbayar." />
      </div>

      <div class="form-group" style="margin-top: 16px">
        <label class="radio-row">
          <input type="checkbox" name="is_active" value="1" @checked($isActive)>
          Tampilkan di profil
        </label>
      </div>

      <div class="form-actions" style="margin-top: 24px">
        <a href="{{ route('catalog.packages.index') }}" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">Simpan Paket</button>
      </div>
    </section>
  </form>
@endsection
