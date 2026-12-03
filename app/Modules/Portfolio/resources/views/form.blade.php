@extends('shared::layouts.architect')

@php
  $isEdit = $portfolio !== null;
  $heading = $isEdit ? 'Ubah portofolio' : 'Tambah portofolio';
  $maxMb = config('teman_arsitek.uploads.max_image_kb') / 1024;
  $selectedType = old('building_type', $portfolio?->building_type?->value);
  $imageErrors = collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten());
@endphp

@section('title', $heading)

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('portfolio.index') }}">Portofolio Saya</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $heading }}</span>
  </nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $isEdit ? 'Ubah Portofolio' : 'Tambah Portofolio' }}</h1>
      <p class="page-subtitle">Kolom bertanda <span class="form-required" aria-hidden="true">*</span> wajib diisi.</p>
    </div>
  </div>

  @if ($errors->any())
    <x-alert type="error" class="page-flash">
      <x-icon name="alert" />
      <span>Masih ada data yang perlu diperbaiki. Data yang sudah kamu isi tetap tersimpan di form.</span>
    </x-alert>
  @endif

  <form method="POST" action="{{ $isEdit ? route('portfolio.update', $portfolio) : route('portfolio.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    <div class="portfolio-form-layout">
      <section class="card" aria-labelledby="data-title">
        <h2 id="data-title" class="section-title" style="margin-bottom: 20px">Data Karya</h2>

        <div class="form-grid">
          <div class="form-grid__full">
            <x-form.input name="title" label="Judul karya" :value="$portfolio?->title" required maxlength="150" placeholder="mis. Rumah Tropis Dago" />
          </div>

          <div class="form-group">
            <label for="building_type">Jenis bangunan<span class="form-required" aria-hidden="true">*</span></label>
            <select id="building_type" name="building_type" @class(['form-control', 'is-invalid' => $errors->has('building_type')]) @error('building_type') aria-invalid="true" @enderror>
              <option value="">Pilih jenis</option>
              @foreach ($buildingTypes as $value => $label)
                <option value="{{ $value }}" @selected((string) $selectedType === (string) $value)>{{ $label }}</option>
              @endforeach
            </select>
            <x-form.error name="building_type" />
          </div>

          <x-form.input name="year" label="Tahun" type="number" :value="$portfolio?->year" required inputmode="numeric" :min="config('teman_arsitek.portfolio.min_year')" :max="now()->year" :placeholder="now()->year" />

          <div class="form-grid__full">
            <x-form.input name="location" label="Lokasi" :value="$portfolio?->location" required maxlength="150" placeholder="Kecamatan, Kota" />
          </div>

          <div class="form-grid__full">
            <x-form.textarea name="description" label="Deskripsi" :value="$portfolio?->description" maxlength="5000" placeholder="Ceritakan konsep, luas, dan hal menarik dari proyek ini…" />
          </div>

          <div class="form-grid__full form-group">
            <label for="images">Foto karya @unless ($isEdit)<span class="form-required" aria-hidden="true">*</span>@endunless</label>
            <label class="file-trigger portfolio-upload">
              <input type="file" id="images" name="images[]" multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-file-label="images-file-name" aria-describedby="images-hint" @if ($imageErrors->isNotEmpty()) aria-invalid="true" @endif>
              <span class="portfolio-upload__box @if ($imageErrors->isNotEmpty()) is-invalid @endif">
                <x-icon name="upload" />
                <strong>{{ $isEdit ? 'Tambah foto baru' : 'Klik untuk memilih foto' }}</strong>
                <span>JPG atau PNG, maks {{ $maxMb }} MB per foto</span>
              </span>
            </label>
            <span id="images-file-name" class="file-name" aria-live="polite"></span>
            <p id="images-hint" class="form-hint">Foto pertama dipakai sebagai sampul. Maksimal {{ config('teman_arsitek.portfolio.max_images') }} foto.</p>
            @foreach ($imageErrors->unique() as $message)
              <p class="form-error">{{ $message }}</p>
            @endforeach
          </div>

          @if ($isEdit)
            <fieldset class="form-grid__full fieldset-reset">
              <legend class="form-label">Foto saat ini</legend>
              <ul class="portfolio-images">
                @foreach ($portfolio->images as $image)
                  <li class="portfolio-images__item">
                    <img src="{{ $image->publicUrl() }}" alt="{{ $image->caption ?? $portfolio->title }}" loading="lazy">
                    <label class="portfolio-images__remove">
                      <input type="checkbox" name="remove_image_ids[]" value="{{ $image->id }}" @checked(in_array($image->id, old('remove_image_ids', [])))>
                      Hapus foto ini
                    </label>
                  </li>
                @endforeach
              </ul>
            </fieldset>
          @endif
        </div>

        <div class="form-actions" style="margin-top: 24px">
          <a href="{{ route('portfolio.index') }}" class="btn btn-secondary">Batal</a>
          <button type="submit" class="btn btn-primary">Simpan Portofolio</button>
        </div>
      </section>

      <aside class="card portfolio-help" aria-labelledby="help-title">
        <h2 id="help-title" class="section-title">Sebelum menyimpan</h2>
        <ul>
          <li>Gunakan foto yang terang dan tajam.</li>
          <li>Foto pertama dipakai sebagai sampul.</li>
          <li>Format JPG atau PNG, maksimal {{ $maxMb }} MB per foto.</li>
          <li>Setelah disimpan, status menjadi <strong>Menunggu</strong> sampai disetujui admin.</li>
        </ul>
      </aside>
    </div>
  </form>
@endsection
