@props(['title', 'icon' => 'inbox'])

<div {{ $attributes->class(['empty-state']) }}>
  <span class="empty-state__icon"><x-icon :name="$icon" size="lg" /></span>
  <p class="empty-state__title">{{ $title }}</p>
  @if (trim($slot) !== '')
    <p>{{ $slot }}</p>
  @endif
</div>
