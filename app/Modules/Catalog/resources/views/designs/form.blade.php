@extends('shared::layouts.architect')

@php
  use App\Modules\Catalog\Enums\DesignStatus;

  $isEdit = $design !== null;
  $isHidden = $isEdit && $design->status === DesignStatus::Hidden;
  $heading = $isEdit ? 'Ubah desain' : 'Tambah desain';
  $maxMb = config('teman_arsitek.uploads.max_image_kb') / 1024;
  $selectedCategory = old('category_id', $design?->category_id);
  $selectedStatus = old('status', $design?->status?->value ?? DesignStatus::Draft->value);
  $imageErrors = collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten());
@endphp

@section('title', $heading)

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('catalog.designs.index') }}">Desain Saya</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $heading }}</span>
  </nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">{{ $isEdit ? 'Ubah Desain' : 'Tambah Desain' }}</h1>
      <p class="page-subtitle">Kolom bertanda <span class="form-required" aria-hidden="true">*</span> wajib diisi.</p>
    </div>
  </div>

  @if ($errors->any())
    <x-alert type="error" class="page-flash">
      <x-icon name="alert" />
      <span>Masih ada data yang perlu diperbaiki. Data yang sudah kamu isi tetap tersimpan di form.</span>
    </x-alert>
  @endif

  <form method="POST" action="{{ $isEdit ? route('catalog.designs.update', $design) : route('catalog.designs.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    <div class="portfolio-form-layout">
      <div class="page-stack">
        <section class="card" aria-labelledby="info-title">
          <h2 id="info-title" class="section-title" style="margin-bottom: 20px">Informasi desain</h2>
          <div class="form-grid">
            <div class="form-grid__full">
              <x-form.input name="title" label="Judul desain" :value="$design?->title" required maxlength="150" placeholder="mis. Rumah Tropis 2 Lantai" />
            </div>

            <div class="form-grid__full form-group">
              <label for="category_id">Kategori<span class="form-required" aria-hidden="true">*</span></label>
              <select id="category_id" name="category_id" @class(['form-control', 'is-invalid' => $errors->has('category_id')]) @error('category_id') aria-invalid="true" @enderror>
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                  <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
              </select>
              <x-form.error name="category_id" />
            </div>

            <div class="form-grid__full">
              <x-form.textarea name="description" label="Deskripsi" :value="$design?->description" maxlength="5000" placeholder="Ceritakan konsep, tata ruang, dan keunggulan desain ini…" />
            </div>
          </div>
        </section>

        <section class="card" aria-labelledby="price-title">
          <h2 id="price-title" class="section-title" style="margin-bottom: 20px">Kisaran harga</h2>
          <div class="form-grid">
            <x-form.input name="price_min" label="Harga minimum (Rp)" :value="$design?->price_min" required inputmode="numeric" placeholder="5.000.000" />
            <x-form.input name="price_max" label="Harga maksimum (Rp)" :value="$design?->price_max" required inputmode="numeric" placeholder="15.000.000" />
          </div>
          <p class="form-hint">Perkiraan biaya jasa desain. Harga bersifat indikatif dan bukan penawaran resmi.</p>
        </section>

        <section class="card" aria-labelledby="spec-title">
          <h2 id="spec-title" class="section-title" style="margin-bottom: 20px">Spesifikasi (opsional)</h2>
          <div class="form-grid">
            <x-form.input name="building_area" label="Luas bangunan (m²)" type="number" :value="$design?->building_area" inputmode="numeric" min="1" />
            <x-form.input name="land_area" label="Luas tanah (m²)" type="number" :value="$design?->land_area" inputmode="numeric" min="1" />
            <x-form.input name="floors" label="Jumlah lantai" type="number" :value="$design?->floors" inputmode="numeric" min="1" />
            <x-form.input name="bedrooms" label="Kamar tidur" type="number" :value="$design?->bedrooms" inputmode="numeric" min="0" />
            <x-form.input name="bathrooms" label="Kamar mandi" type="number" :value="$design?->bathrooms" inputmode="numeric" min="0" />
          </div>
        </section>

        <section class="card" aria-labelledby="photo-title">
          <h2 id="photo-title" class="section-title" style="margin-bottom: 20px">Foto</h2>
          <div class="form-grid">
            <div class="form-grid__full form-group">
              <label for="images">Foto desain @unless ($isEdit)<span class="form-required" aria-hidden="true">*</span>@endunless</label>
              <label class="file-trigger portfolio-upload">
                <input type="file" id="images" name="images[]" multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-file-label="images-file-name" aria-describedby="images-hint" @if ($imageErrors->isNotEmpty()) aria-invalid="true" @endif>
                <span class="portfolio-upload__box @if ($imageErrors->isNotEmpty()) is-invalid @endif">
                  <x-icon name="upload" />
                  <strong>{{ $isEdit ? 'Tambah foto baru' : 'Klik untuk memilih foto' }}</strong>
                  <span>JPG atau PNG, maks {{ $maxMb }} MB per foto</span>
                </span>
              </label>
              <span id="images-file-name" class="file-name" aria-live="polite"></span>
              <p id="images-hint" class="form-hint">Foto pertama dipakai sebagai sampul. Maksimal {{ config('teman_arsitek.catalog.max_design_images') }} foto.</p>
              @foreach ($imageErrors->unique() as $message)
                <p class="form-error">{{ $message }}</p>
              @endforeach
            </div>

            @if ($isEdit)
              <fieldset class="form-grid__full fieldset-reset">
                <legend class="form-label">Foto saat ini</legend>
                <ul class="portfolio-images">
                  @foreach ($design->images as $image)
                    <li class="portfolio-images__item">
                      <img src="{{ $image->publicUrl() }}" alt="{{ $image->caption ?? $design->title }}" loading="lazy">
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
        </section>

        <section class="card" aria-labelledby="status-title">
          <h2 id="status-title" class="section-title" style="margin-bottom: 20px">Status</h2>
          @if ($isHidden)
            <x-alert type="error">
              <x-icon name="alert" />
              <span>Desain ini disembunyikan admin: {{ rtrim($design->hidden_reason, '.') }}. Perubahan tetap disimpan, tetapi desain tidak tampil sampai dipulihkan admin.</span>
            </x-alert>
          @else
            <fieldset class="fieldset-reset">
              <legend class="form-label">Status desain<span class="form-required" aria-hidden="true">*</span></legend>
              <label class="radio-row">
                <input type="radio" name="status" value="{{ DesignStatus::Draft->value }}" @checked($selectedStatus === DesignStatus::Draft->value)>
                Simpan sebagai draf
              </label>
              <label class="radio-row">
                <input type="radio" name="status" value="{{ DesignStatus::Published->value }}" @checked($selectedStatus === DesignStatus::Published->value)>
                Terbitkan
              </label>
              <x-form.error name="status" />
            </fieldset>
          @endif

          <div class="form-actions" style="margin-top: 24px">
            <a href="{{ route('catalog.designs.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Desain</button>
          </div>
        </section>
      </div>

      <aside class="card portfolio-help" aria-labelledby="help-title">
        <h2 id="help-title" class="section-title">Sebelum menyimpan</h2>
        <ul>
          <li>Gunakan foto yang terang dan tajam.</li>
          <li>Foto pertama dipakai sebagai sampul.</li>
          <li>Desain berstatus Terbit tampil di pencarian setelah profil Anda terverifikasi.</li>
        </ul>
      </aside>
    </div>
  </form>
@endsection
