@props(['portfolio', 'linked' => true])

<article {{ $attributes->class(['public-card', 'public-card--portfolio']) }}>
  <div class="public-card__cover">
    @if ($portfolio->coverUrl())
      <img src="{{ $portfolio->coverUrl() }}" alt="{{ $portfolio->title }}" loading="lazy">
    @else
      <span class="public-card__placeholder"><x-icon name="image" size="lg" /></span>
    @endif
  </div>
  <div class="public-card__body">
    <p class="public-card__meta">{{ $portfolio->year }}</p>
    <h3 class="public-card__title">
      @if ($linked)
        <a href="{{ route('portfolio.public.show', $portfolio->id) }}" class="public-card__link">{{ $portfolio->title }}</a>
      @else
        {{ $portfolio->title }}
      @endif
    </h3>
    <p class="public-card__meta">{{ $portfolio->building_type->label() }} · {{ $portfolio->location }} · {{ $portfolio->images_count }} foto</p>
    @if ($linked)
      <span class="public-card__cta" aria-hidden="true">Lihat detail →</span>
    @else
      <span class="public-card__meta">Tampil publik setelah profil terverifikasi</span>
    @endif
  </div>
</article>
