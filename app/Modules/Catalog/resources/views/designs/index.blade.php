@extends('shared::layouts.architect')

@section('title', 'Desain Saya')

@php
  use App\Modules\Catalog\Enums\DesignStatus;

  $tabs = [['value' => 'all', 'label' => 'Semua', 'count' => $counts['all']]];
  foreach (DesignStatus::cases() as $case) {
      $tabs[] = [
          'value' => $case->value,
          'label' => ['draft' => 'Draf', 'published' => 'Terbit', 'hidden' => 'Disembunyikan'][$case->value],
          'count' => $counts[$case->value],
      ];
  }
@endphp

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">Desain Saya</h1>
      <p class="page-subtitle">Desain yang terbit tampil di pencarian setelah profil Anda terverifikasi.</p>
    </div>
    <a href="{{ route('catalog.designs.create') }}" class="btn btn-primary">Tambah Desain</a>
  </div>

  <div class="page-stack">
    <x-filter-tabs :tabs="$tabs" param="status" :current="$currentStatus" label="Saring desain berdasarkan status" />

    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong.">
        <a href="{{ request()->fullUrlWithQuery(['page' => 1]) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state title="Belum ada desain. Tambahkan desain pertama Anda." icon="image" />
    @else
      <ul class="portfolio-grid">
        @foreach ($items as $design)
          <li class="card portfolio-card">
            <div class="portfolio-card__cover">
              @if ($design->coverUrl())
                <img src="{{ $design->coverUrl() }}" alt="{{ $design->title }}" loading="lazy">
              @else
                <span class="portfolio-card__placeholder"><x-icon name="image" size="lg" /></span>
              @endif
              <x-status-badge :status="$design->status" class="portfolio-card__badge" />
            </div>
            <div class="portfolio-card__body">
              <h2 class="portfolio-card__title">{{ $design->title }}</h2>
              <p class="portfolio-card__meta">{{ $design->category->name }} · {{ $design->priceLabel() }}</p>
              @if ($design->status === DesignStatus::Hidden)
                <p class="portfolio-card__reason">Disembunyikan admin: {{ $design->hidden_reason }}</p>
              @endif
              <div class="portfolio-card__actions">
                <a href="{{ route('catalog.designs.edit', $design) }}" class="btn btn-secondary btn-sm">Ubah</a>
                <form method="POST" action="{{ route('catalog.designs.destroy', $design) }}" data-confirm="Hapus desain ini beserta semua fotonya?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                </form>
              </div>
            </div>
          </li>
        @endforeach
      </ul>

      <x-pagination :paginator="$items" />
    @endif
  </div>
@endsection
