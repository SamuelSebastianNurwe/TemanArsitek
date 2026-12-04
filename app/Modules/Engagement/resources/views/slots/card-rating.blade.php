@php
  $ratingCount = (int) ($profile->rating_count ?? 0);
@endphp

@pushOnce('styles', 'engagement-css')
  <link rel="stylesheet" href="{{ asset('style/engagement.css') }}">
@endPushOnce

@if ($ratingCount > 0)
  <p class="public-card__rating">
    <x-engagement::stars :value="(float) $profile->rating_average" size="sm" />
    <span>{{ number_format((float) $profile->rating_average, 1, ',', '.') }} ({{ $ratingCount }})</span>
  </p>
@else
  <p class="public-card__rating text-muted">Belum ada ulasan</p>
@endif
