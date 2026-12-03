@props(['placeholder' => 'Cari…', 'keep' => []])

{{-- keep: nama query yang ikut dipertahankan saat mencari (mis. status/role). --}}
<form method="GET" action="{{ url()->current() }}" class="search-box" role="search">
  <label for="search" class="sr-only">{{ $placeholder }}</label>
  <x-icon name="search" />
  <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" maxlength="100" autocomplete="off">
  @foreach ($keep as $name)
    @if (filled(request($name)))
      <input type="hidden" name="{{ $name }}" value="{{ request($name) }}">
    @endif
  @endforeach
</form>
