@extends('shared::layouts.public')

@section('title', $profile->user->name)

@php
  $name = $profile->user->name;
  $portfolios = $profile->approvedPortfolios;
  $photo = $profile->photoPublicUrl();
  $joined = $profile->user->created_at->locale('id')->translatedFormat('M Y');
  $isPreview = $isPreview ?? false;
@endphp

@section('content')
  @if ($isPreview)
    <x-alert :type="$profile->isPubliclyVisible() ? 'info' : 'warning'" class="page-flash">
      <x-icon name="eye" />
      <span>
        @if ($profile->isPubliclyVisible())
          Ini tampilan profil kamu untuk pengunjung.
        @else
          Pratinjau: profil kamu belum tampil ke publik (status: {{ $profile->verification_status->label() }}). Hanya portofolio yang disetujui yang akan tampil.
        @endif
      </span>
    </x-alert>
  @endif

  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('architect.public.index') }}">Arsitek</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $name }}</span>
  </nav>

  <header class="public-header">
    <x-avatar :name="$name" :src="$photo" size="xl" />
    <div>
      <h1 class="page-title">{{ $name }}</h1>
      @if ($profile->isPubliclyVisible())
        <p><span class="badge badge--success">Terverifikasi</span></p>
      @endif
      <p>{{ $profile->specialization }}</p>
      <p class="text-muted">{{ $profile->city }}</p>
    </div>
  </header>

  <div class="two-col two-col--aside-right">
    <div class="page-stack">
      @if ($portfolios->isNotEmpty())
        <section aria-label="Galeri sorotan">
          <div class="public-gallery" tabindex="0">
            @foreach ($portfolios as $portfolio)
              @foreach ($portfolio->images as $image)
                <figure class="public-gallery__item">
                  <img src="{{ $image->publicUrl() }}" alt="{{ $image->caption ?: $portfolio->title }}" loading="lazy">
                </figure>
              @endforeach
            @endforeach
          </div>
        </section>
      @endif

      <section class="card" aria-labelledby="about-title">
        <h2 id="about-title" class="section-title">Tentang Arsitek</h2>
        <p>{{ $profile->bio }}</p>
      </section>

      <section class="card" aria-labelledby="info-title">
        <h2 id="info-title" class="section-title" style="margin-bottom: 14px">Info Singkat</h2>
        <dl class="info-grid">
          <div><dt>Keahlian</dt><dd>{{ $profile->specialization }}</dd></div>
          <div><dt>Kota domisili</dt><dd>{{ $profile->city }}</dd></div>
          <div><dt>Pengalaman</dt><dd>{{ $profile->experience_years }} tahun</dd></div>
          <div><dt>Jenis bangunan</dt><dd>{{ $buildingTypes ? implode(', ', array_map(fn ($type) => $type->label(), $buildingTypes)) : '—' }}</dd></div>
          <div><dt>Bergabung sejak</dt><dd>{{ $joined }}</dd></div>
          <div><dt>Jumlah karya</dt><dd>{{ $portfolios->count() }} portofolio</dd></div>
        </dl>
      </section>

      <x-architect::slot name="layanan-harga" :profile="$profile" />

      <section class="card" aria-labelledby="portfolio-title">
        <h2 id="portfolio-title" class="section-title" style="margin-bottom: 14px">Portofolio ({{ $portfolios->count() }} karya)</h2>
        @if ($portfolios->isEmpty())
          <x-empty-state title="Arsitek ini belum menambahkan portofolio." icon="image" />
        @else
          <div class="public-grid public-grid--wide">
            @foreach ($portfolios as $portfolio)
              <x-portfolio::portfolio-card :portfolio="$portfolio" :linked="$profile->isPubliclyVisible()" />
            @endforeach
          </div>
        @endif
      </section>

      <x-architect::slot name="ulasan" :profile="$profile" />
    </div>

    <aside class="public-aside" aria-label="Ringkasan arsitek">
      <div class="public-summary">
        <div class="public-card__person">
          <x-avatar :name="$name" :src="$photo" size="sm" />
          <div>
            <p class="public-card__title">{{ $name }}</p>
            @if ($profile->isPubliclyVisible())
              <span class="badge badge--success">Terverifikasi</span>
            @endif
          </div>
        </div>
        <dl class="info-grid public-summary__info">
          <div><dt>Kota</dt><dd>{{ $profile->city }}</dd></div>
          <div><dt>Pengalaman</dt><dd>{{ $profile->experience_years }} tahun</dd></div>
          <div><dt>Karya</dt><dd>{{ $portfolios->count() }}</dd></div>
        </dl>

        <div class="public-summary__contact">
          <p class="text-muted text-small">Kontak</p>
          @auth
            <p><strong>{{ $profile->phone }}</strong></p>
          @else
            <a href="{{ route('login') }}">Masuk untuk melihat kontak</a>
          @endauth
        </div>

        <div class="public-summary__action">
          <x-architect::slot name="profil-aksi" :profile="$profile">
            <button type="button" class="btn btn-primary btn-block" disabled>Segera hadir</button>
          </x-architect::slot>
        </div>
      </div>
    </aside>
  </div>
@endsection
