@props(['value', 'size' => 'md'])

@php
  $filled = (int) round($value);
@endphp

@pushOnce('styles', 'engagement-css')
  <link rel="stylesheet" href="{{ asset('style/engagement.css') }}">
@endPushOnce

<span {{ $attributes->class(['stars', 'stars--'.$size]) }} role="img" aria-label="Peringkat {{ number_format($value, 1, ',', '.') }} dari 5">
  @foreach (range(1, 5) as $position)
    <span class="stars__star {{ $position <= $filled ? 'is-filled' : '' }}" aria-hidden="true">★</span>
  @endforeach
</span>
