{{-- Variabel: $target (Design|ArchitectProfile). $isFavorited, $favoritesCount, $canFavorite diisi view composer. --}}
@php
  $isDesign = $target instanceof \App\Modules\Catalog\Models\Design;
  $storeUrl = $isDesign
      ? route('engagement.favorites.designs.store', $target->id)
      : route('engagement.favorites.architects.store', $target->id);
  $destroyUrl = $isDesign
      ? route('engagement.favorites.designs.destroy', $target->id)
      : route('engagement.favorites.architects.destroy', $target->id);
@endphp

@if ($canFavorite || ! auth()->check())
  <div class="favorite-action">
    @if (! auth()->check())
      <a href="{{ route('login') }}" class="btn btn-secondary btn-block">
        <x-icon name="heart" /> Masuk untuk menyimpan
      </a>
    @elseif ($isFavorited)
      <form method="POST" action="{{ $destroyUrl }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-secondary btn-block" aria-pressed="true">
          <x-icon name="heart" /> Tersimpan di Favorit
        </button>
      </form>
    @else
      <form method="POST" action="{{ $storeUrl }}">
        @csrf
        <button type="submit" class="btn btn-secondary btn-block" aria-pressed="false">
          <x-icon name="heart" /> Simpan ke Favorit
        </button>
      </form>
    @endif

    @if ($favoritesCount > 0)
      <p class="text-muted text-small">Disimpan {{ $favoritesCount }} kali</p>
    @endif
  </div>
@endif
