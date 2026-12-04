@extends('shared::layouts.public')

@section('title', 'Favorit Saya')

@php
  $isDesigns = $type === \App\Modules\Engagement\Enums\FavoriteType::Designs;
  $tabs = collect($types)
      ->map(fn ($tab) => ['value' => $tab->value, 'label' => $tab->label(), 'count' => $counts[$tab->value]])
      ->all();
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Favorit Saya</span>
  </nav>

  <div class="page-stack">
    <div>
      <h1 class="page-title">Favorit Saya</h1>
      <p class="page-subtitle">Desain dan arsitek yang Anda simpan, terbaru di atas.</p>
    </div>

    <x-filter-tabs param="type" :current="$type->value" :tabs="$tabs" label="Pilih jenis favorit" />

    @if ($counts['unavailable'] > 0)
      <x-alert type="info">
        <x-icon name="info" />
        <span>{{ $counts['unavailable'] }} item tersimpan tidak lagi tersedia untuk publik dan tidak ditampilkan.</span>
      </x-alert>
    @endif

    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="heart">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="$isDesigns ? 'Belum ada desain favorit. Simpan desain dari halaman detailnya.' : 'Belum ada arsitek favorit. Simpan arsitek dari profilnya.'" icon="heart" />
    @else
      <div class="public-grid">
        @foreach ($items as $item)
          <div class="favorite-item" style="display: flex; flex-direction: column; gap: 8px">
            @if ($isDesigns)
              <x-catalog::design-card :design="$item" />
              @php $removeUrl = route('engagement.favorites.designs.destroy', $item->id); @endphp
            @else
              <x-architect::architect-card :profile="$item" />
              @php $removeUrl = route('engagement.favorites.architects.destroy', $item->id); @endphp
            @endif
            <form method="POST" action="{{ $removeUrl }}">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-secondary btn-block">Hapus dari favorit</button>
            </form>
          </div>
        @endforeach
      </div>
    @endif

    <x-pagination :paginator="$items" />
  </div>
@endsection
