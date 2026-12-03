@extends('shared::layouts.public')

@section('title', $portfolio->title)

@php
  $architect = $portfolio->architectProfile;
  $architectName = $architect->user->name;
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('architect.public.index') }}">Arsitek</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('architect.public.show', $architect->id) }}">{{ $architectName }}</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $portfolio->title }}</span>
  </nav>

  <div class="two-col two-col--aside-right">
    <div class="page-stack">
      <section aria-label="Galeri foto">
        <div class="public-gallery" tabindex="0">
          @foreach ($portfolio->images as $image)
            <figure class="public-gallery__item public-gallery__item--captioned">
              <img src="{{ $image->publicUrl() }}" alt="{{ $image->caption ?: $portfolio->title }}" loading="lazy">
              @if ($image->caption)
                <figcaption>{{ $image->caption }}</figcaption>
              @endif
            </figure>
          @endforeach
        </div>
      </section>

      <section class="card" aria-labelledby="about-title">
        <h1 class="page-title">{{ $portfolio->title }}</h1>
        <h2 id="about-title" class="section-title" style="margin-top: 14px">Tentang karya ini</h2>
        <p>{{ $portfolio->description ?: 'Belum ada deskripsi.' }}</p>
      </section>
    </div>

    <aside class="public-aside" aria-label="Ringkasan karya">
      <div class="public-summary">
        <h2 class="section-title" style="margin-bottom: 14px">Ringkasan</h2>
        <dl class="info-grid">
          <div><dt>Jenis bangunan</dt><dd>{{ $portfolio->building_type->label() }}</dd></div>
          <div><dt>Tahun</dt><dd>{{ $portfolio->year }}</dd></div>
          <div><dt>Lokasi</dt><dd>{{ $portfolio->location }}</dd></div>
          <div><dt>Jumlah foto</dt><dd>{{ $portfolio->images->count() }}</dd></div>
        </dl>

        <hr class="divider">
        <p class="text-muted text-small">Dikerjakan oleh</p>
        <div class="public-card__person">
          <x-avatar :name="$architectName" :src="$architect->photoPublicUrl()" size="sm" />
          <div>
            <p class="public-card__title">{{ $architectName }}</p>
            <span class="badge badge--success">Terverifikasi</span>
          </div>
        </div>
        <a href="{{ route('architect.public.show', $architect->id) }}" class="btn btn-secondary btn-block" style="margin-top: 14px">Lihat profil arsitek</a>
      </div>
    </aside>
  </div>

  @if ($otherWorks->isNotEmpty())
    <section class="public-others" aria-labelledby="others-title">
      <h2 id="others-title" class="section-title" style="margin-bottom: 14px">Karya lain dari {{ $architectName }}</h2>
      <div class="public-grid">
        @foreach ($otherWorks as $work)
          <x-portfolio::portfolio-card :portfolio="$work" />
        @endforeach
      </div>
    </section>
  @endif
@endsection
