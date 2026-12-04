@props(['profile'])

@php
  $cover = $profile->latestApprovedPortfolio?->coverUrl();
  $name = $profile->user->name;
@endphp

<article {{ $attributes->class(['public-card', 'public-card--architect']) }}>
  <div class="public-card__cover">
    @if ($cover)
      <img src="{{ $cover }}" alt="Karya {{ $name }}" loading="lazy">
    @else
      <span class="public-card__placeholder"><x-icon name="image" size="lg" /><span>Belum ada portofolio</span></span>
    @endif
  </div>
  <div class="public-card__body">
    <div class="public-card__person">
      <x-avatar :name="$name" :src="$profile->photoPublicUrl()" size="sm" />
      <div>
        <h2 class="public-card__title">
          <a href="{{ route('architect.public.show', $profile->id) }}" class="public-card__link">{{ $name }}</a>
        </h2>
        <span class="badge badge--success">Terverifikasi</span>
      </div>
    </div>
    <p class="public-card__clamp">{{ $profile->specialization }}</p>
    <p class="public-card__meta">{{ $profile->city }} · {{ $profile->experience_years }} tahun</p>
    <p class="public-card__meta"><strong>{{ $profile->approved_portfolios_count ?? $profile->approvedPortfolios->count() }} karya</strong></p>
    <div class="public-card__extra">
      <x-architect::slot name="kartu-rating" :profile="$profile" />
      <x-architect::slot name="kartu-harga" :profile="$profile" />
    </div>
    <span class="public-card__cta" aria-hidden="true">Lihat profil →</span>
  </div>
</article>
