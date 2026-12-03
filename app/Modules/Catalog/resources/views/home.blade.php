@extends('shared::layouts.public')

@section('title', 'Teman Arsitek — Temukan desain rumah dan arsitek')

@section('content')
  <div class="page-stack">
    <section class="home-hero" aria-labelledby="home-title">
      <h1 id="home-title" class="home-hero__title">Temukan desain rumah dan arsitek di sekitar Anda</h1>
      <p class="home-hero__subtitle">Saring berdasarkan lokasi, kategori, dan kisaran harga dalam satu pencarian.</p>

      <form method="GET" action="{{ route('search.index') }}" class="home-hero__form" role="search">
        <div class="form-group">
          <label for="home-q">Kata kunci</label>
          <input id="home-q" type="search" name="q" placeholder="Cari judul desain atau nama arsitek…" maxlength="{{ config('teman_arsitek.search.keyword_max_length') }}" autocomplete="off">
        </div>
        <div class="form-group">
          <label for="home-location">Lokasi</label>
          <select id="home-location" name="location">
            <option value="">Semua lokasi</option>
            @foreach ($locationsByProvince as $province => $locations)
              <optgroup label="{{ $province }}">
                @foreach ($locations as $location)
                  <option value="{{ $location->id }}">{{ $location->label() }}</option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label for="home-category">Kategori</label>
          <select id="home-category" name="category">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
              <option value="{{ $category->slug }}">{{ $category->name }}</option>
            @endforeach
          </select>
        </div>
        <button type="submit" class="btn btn-primary"><x-icon name="search" size="sm" /> Cari</button>
      </form>
      <p class="home-hero__alt">Ingin langsung memilih arsitek? <a href="{{ route('architect.public.index') }}">Cari Arsitek</a></p>
    </section>

    <section aria-labelledby="home-categories">
      <h2 id="home-categories" class="section-title">Kategori desain</h2>
      <div class="home-chips">
        @foreach ($categories as $category)
          <a href="{{ route('search.index', ['category' => $category->slug]) }}" class="chip home-chip">{{ $category->name }} ({{ $category->visible_designs_count }})</a>
        @endforeach
      </div>
    </section>

    <section aria-labelledby="home-latest">
      <h2 id="home-latest" class="section-title">Desain terbaru</h2>
      @if ($latestDesigns->isEmpty())
        <x-empty-state title="Belum ada desain yang diterbitkan." />
      @else
        <div class="public-grid">
          @foreach ($latestDesigns as $design)
            <x-catalog::design-card :design="$design" />
          @endforeach
        </div>
        <p class="home-more"><a href="{{ route('search.index') }}" class="btn btn-secondary">Lihat semua desain</a></p>
      @endif
    </section>

    <section class="home-cta" aria-labelledby="home-architects">
      <h2 id="home-architects" class="section-title">Butuh arsitek terverifikasi?</h2>
      <p>Lihat profil, layanan, dan karya arsitek yang sudah diverifikasi admin.</p>
      <a href="{{ route('architect.public.index') }}" class="btn btn-primary">Lihat daftar arsitek</a>
    </section>
  </div>
@endsection
