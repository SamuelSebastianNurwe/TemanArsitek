@props(['design'])

@php
  $architect = $design->architectProfile;
  $place = $architect->location?->label() ?? $architect->city;
@endphp

<article {{ $attributes->class(['public-card', 'public-card--design']) }}>
  <div class="public-card__cover">
    @if ($design->coverUrl())
      <img src="{{ $design->coverUrl() }}" alt="{{ $design->title }}" loading="lazy">
    @else
      <span class="public-card__placeholder"><x-icon name="image" size="lg" /></span>
    @endif
  </div>
  <div class="public-card__body">
    <h3 class="public-card__title">
      <a href="{{ route('catalog.public.designs.show', $design->id) }}" class="public-card__link">{{ $design->title }}</a>
    </h3>
    <p class="public-card__meta">{{ $design->category->name }} · {{ $place }}</p>
    <p class="public-card__price">{{ $design->startingPriceLabel() }}</p>
    <p class="public-card__meta">{{ $architect->user->name }}</p>
  </div>
</article>
