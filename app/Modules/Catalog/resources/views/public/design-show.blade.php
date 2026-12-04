@extends('shared::layouts.public')

@section('title', $design->title)

@php
  $architect = $design->architectProfile;
  $architectName = $architect->user->name;
  $place = $architect->location?->label() ?? $architect->city;
  $specs = array_filter([
      'Luas bangunan' => $design->building_area !== null ? $design->building_area.' m²' : null,
      'Luas tanah' => $design->land_area !== null ? $design->land_area.' m²' : null,
      'Jumlah lantai' => $design->floors,
      'Kamar tidur' => $design->bedrooms,
      'Kamar mandi' => $design->bathrooms,
  ], fn ($value) => $value !== null);
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('search.index') }}">Cari Desain</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $design->title }}</span>
  </nav>

  <div class="two-col two-col--aside-right">
    <div class="page-stack">
      @if ($design->images->isNotEmpty())
        <section aria-label="Galeri foto">
          <div class="public-gallery" tabindex="0">
            @foreach ($design->images as $image)
              <figure class="public-gallery__item public-gallery__item--captioned">
                <img src="{{ $image->publicUrl() }}" alt="{{ $image->caption ?: $design->title }}" loading="lazy">
                @if ($image->caption)
                  <figcaption>{{ $image->caption }}</figcaption>
                @endif
              </figure>
            @endforeach
          </div>
        </section>
      @endif

      <section class="card" aria-labelledby="design-title">
        <h1 id="design-title" class="page-title">{{ $design->title }}</h1>
        <p><span class="badge badge--neutral">{{ $design->category->name }}</span></p>
        <h2 class="section-title" style="margin-top: 14px">Kisaran harga</h2>
        <p class="public-price">{{ $design->priceLabel() }}</p>
        <p class="text-muted text-small">Harga bersifat indikatif dan bukan penawaran resmi.</p>
      </section>

      @if ($specs)
        <section class="card" aria-labelledby="specs-title">
          <h2 id="specs-title" class="section-title" style="margin-bottom: 14px">Spesifikasi</h2>
          <dl class="info-grid">
            @foreach ($specs as $label => $value)
              <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
          </dl>
        </section>
      @endif

      <section class="card" aria-labelledby="about-title">
        <h2 id="about-title" class="section-title">Tentang desain ini</h2>
        <p>{{ $design->description }}</p>
      </section>
    </div>

    <aside class="public-aside" aria-label="Arsitek perancang">
      <div class="public-summary">
        <p class="text-muted text-small">Dirancang oleh</p>
        <div class="public-card__person">
          <x-avatar :name="$architectName" :src="$architect->photoPublicUrl()" size="sm" />
          <div>
            <p class="public-card__title">{{ $architectName }}</p>
            <span class="badge badge--success">Terverifikasi</span>
          </div>
        </div>
        @if ($place)
          <p class="text-muted" style="margin-top: 10px">{{ $place }}</p>
        @endif
        <a href="{{ route('architect.public.show', $architect->id) }}" class="btn btn-secondary btn-block" style="margin-top: 14px">Lihat profil arsitek</a>
        @includeWhen(Route::has('booking.client.create'), 'booking::partials.design-order-button', ['design' => $design])
        <div style="margin-top: 14px">
          @include('engagement::partials.favorite-button', ['target' => $design])
        </div>
      </div>
    </aside>
  </div>

  @if ($otherDesigns->isNotEmpty())
    <section class="public-others" aria-labelledby="others-title">
      <h2 id="others-title" class="section-title" style="margin-bottom: 14px">Desain lain dari {{ $architectName }}</h2>
      <div class="public-grid">
        @foreach ($otherDesigns as $other)
          <x-catalog::design-card :design="$other" />
        @endforeach
      </div>
    </section>
  @endif
@endsection
