@props(['tabs', 'param', 'current', 'label' => 'Saring'])

{{-- tabs: list of ['value' => string, 'label' => string, 'count' => int]; query lain (mis. search) dipertahankan. --}}
<nav class="filter-tabs" aria-label="{{ $label }}">
  @foreach ($tabs as $tab)
    @php $isActive = (string) $current === (string) $tab['value']; @endphp
    <a href="{{ request()->fullUrlWithQuery([$param => $tab['value'], 'page' => null]) }}" @class(['filter-tab', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>
      {{ $tab['label'] }}
      <span class="filter-tab__count">{{ $tab['count'] }}</span>
    </a>
  @endforeach
</nav>
