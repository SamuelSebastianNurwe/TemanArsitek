@props(['name', 'src' => null, 'size' => 'md'])

@php
  $words = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
  $initials = count($words) > 1
      ? mb_substr($words[0], 0, 1).mb_substr(end($words), 0, 1)
      : mb_substr($words[0], 0, 2);
  $tone = crc32($name) % 6;
@endphp

<span {{ $attributes->class(['avatar', 'avatar--'.$size, 'avatar--tone-'.$tone]) }}>
  @if ($src)
    <img src="{{ $src }}" alt="Foto {{ $name }}" loading="lazy">
  @else
    <span aria-hidden="true">{{ mb_strtoupper($initials) }}</span>
  @endif
</span>
