@extends('shared::layouts.public')

@section('title', 'Teman Arsitek — Temukan desain rumah dan arsitek')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/catalog-home.css') }}">
@endpush

@php
  $designCount = $categories->sum('visible_designs_count');
@endphp

@section('content')
  <div class="home">
    <section class="home-hero" aria-labelledby="home-title">
      <div class="home-hero__copy">
        <p class="dimension dimension--start">Arsitek terverifikasi · Indonesia</p>
        <h1 id="home-title" class="home-hero__title">Temukan desain rumah dan arsitek <em>di sekitar Anda</em></h1>
        <p class="home-hero__subtitle">Bandingkan desain, ngobrol langsung dengan arsiteknya, lalu pesan dengan pembayaran bertahap. Semua di satu tempat.</p>

        <form method="GET" action="{{ route('search.index') }}" class="home-search" role="search">
          <div class="form-group home-search__field home-search__field--q">
            <label for="home-q">Kata kunci</label>
            <input id="home-q" type="search" name="q" placeholder="Rumah tropis, dapur terbuka, nama arsitek…" maxlength="{{ config('teman_arsitek.search.keyword_max_length') }}" autocomplete="off">
          </div>
          <div class="form-group home-search__field">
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
          <div class="form-group home-search__field">
            <label for="home-category">Kategori</label>
            <select id="home-category" name="category">
              <option value="">Semua kategori</option>
              @foreach ($categories as $category)
                <option value="{{ $category->slug }}">{{ $category->name }}</option>
              @endforeach
            </select>
          </div>
          <button type="submit" class="btn btn-primary home-search__submit"><x-icon name="search" size="sm" /> Cari</button>
        </form>
        <p class="home-hero__alt">Ingin langsung memilih arsitek? <a href="{{ route('architect.public.index') }}">Cari Arsitek</a></p>
      </div>

      <figure class="home-hero__visual">
        <img src="{{ asset('assests/dapur.jpg') }}" alt="Dapur terbuka dengan kabinet kayu dan meja pulau marmer" width="1920" height="1280" fetchpriority="high">
        <figcaption class="home-hero__tag">Inspirasi: dapur terbuka, kayu &amp; marmer</figcaption>
        <dl class="home-hero__stats">
          <div><dt>Arsitek terverifikasi</dt><dd>{{ $architectCount }}</dd></div>
          <div><dt>Desain siap dipesan</dt><dd>{{ $designCount }}</dd></div>
        </dl>
      </figure>
    </section>

    <section class="home-section reveal" aria-labelledby="home-categories">
      <div class="home-section__head">
        <p class="home-section__index">01</p>
        <h2 id="home-categories" class="section-title">Kategori desain</h2>
      </div>
      <ul class="home-index">
        @foreach ($categories as $category)
          <li>
            <a href="{{ route('search.index', ['category' => $category->slug]) }}" class="home-index__link" aria-label="{{ $category->name }}, {{ $category->visible_designs_count }} desain">
              {{ $category->name }}<sup>({{ $category->visible_designs_count }})</sup>
            </a>
          </li>
        @endforeach
      </ul>
    </section>

    <section class="home-section reveal" aria-labelledby="home-latest">
      <div class="home-section__head">
        <p class="home-section__index">02</p>
        <h2 id="home-latest" class="section-title">Desain terbaru</h2>
        @unless ($latestDesigns->isEmpty())
          <a href="{{ route('search.index') }}" class="home-section__more">Lihat semua desain <span aria-hidden="true">→</span></a>
        @endunless
      </div>
      @if ($latestDesigns->isEmpty())
        <x-empty-state title="Belum ada desain yang diterbitkan." />
      @else
        <div class="public-grid">
          @foreach ($latestDesigns as $design)
            <x-catalog::design-card :design="$design" />
          @endforeach
        </div>
      @endif
    </section>

    <section class="home-section reveal" aria-labelledby="home-steps">
      <div class="home-section__head">
        <p class="home-section__index">03</p>
        <h2 id="home-steps" class="section-title">Dari ide sampai rumah berdiri</h2>
      </div>
      <ol class="home-steps">
        <li class="home-steps__item">
          <h3>Cari dan bandingkan</h3>
          <p>Saring desain menurut kota, gaya, dan kisaran harga. Hanya arsitek yang lolos verifikasi admin yang tampil.</p>
        </li>
        <li class="home-steps__item">
          <h3>Konsultasi dulu</h3>
          <p>Mulai dengan Tanya Singkat gratis atau konsultasi berbayar. Kirim denah, foto lahan, atau video lewat chat.</p>
        </li>
        <li class="home-steps__item">
          <h3>Pesan, bayar bertahap</h3>
          <p>DP 50% di awal, pelunasan setelah pekerjaan selesai. Progres proyek bisa dipantau kapan saja.</p>
        </li>
      </ol>
    </section>

    <section class="home-cta reveal" aria-labelledby="home-architects">
      <div>
        <h2 id="home-architects" class="home-cta__title">Butuh arsitek terverifikasi?</h2>
        <p>Lihat profil, layanan, dan karya arsitek yang sudah diverifikasi admin.</p>
      </div>
      <div class="home-cta__actions">
        <a href="{{ route('architect.public.index') }}" class="btn btn-light">Lihat daftar arsitek</a>
        @guest
          <a href="{{ route('register') }}" class="home-cta__link">Anda arsitek? Bergabung di sini <span aria-hidden="true">→</span></a>
        @endguest
      </div>
    </section>
  </div>
@endsection
