@extends('shared::layouts.architect')

@section('title', 'Portofolio Saya')

@php
  use App\Modules\Portfolio\Enums\PortfolioStatus;

  $tabs = [['value' => 'all', 'label' => 'Semua', 'count' => $counts['all']]];
  foreach (PortfolioStatus::cases() as $case) {
      $tabs[] = ['value' => $case->value, 'label' => $case->shortLabel(), 'count' => $counts[$case->value]];
  }
@endphp

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">Portofolio Saya</h1>
      <p class="page-subtitle">Karya baru atau yang diubah akan ditinjau admin sebelum tampil ke calon klien.</p>
    </div>
    <a href="{{ route('portfolio.create') }}" class="btn btn-primary">Tambah Portofolio</a>
  </div>

  <div class="page-stack">
    <x-filter-tabs :tabs="$tabs" param="status" :current="$currentStatus" label="Saring portofolio berdasarkan status" />

    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong.">
        <a href="{{ request()->fullUrlWithQuery(['page' => 1]) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state title="Belum ada portofolio. Tambahkan karya pertama Anda." icon="image" />
    @else
      <ul class="portfolio-grid">
        @foreach ($items as $portfolio)
          @php $rejected = $portfolio->status === PortfolioStatus::Rejected; @endphp
          <li class="card portfolio-card">
            <div class="portfolio-card__cover">
              @if ($portfolio->coverUrl())
                <img src="{{ $portfolio->coverUrl() }}" alt="{{ $portfolio->title }}" loading="lazy">
              @else
                <span class="portfolio-card__placeholder"><x-icon name="image" size="lg" /></span>
              @endif
              <x-status-badge :status="$portfolio->status" class="portfolio-card__badge" />
            </div>
            <div class="portfolio-card__body">
              <h2 class="portfolio-card__title">{{ $portfolio->title }}</h2>
              <p class="portfolio-card__meta">{{ $portfolio->building_type->label() }} · {{ $portfolio->year }} · {{ $portfolio->location }}</p>
              @if ($portfolio->status === PortfolioStatus::Pending)
                <p class="portfolio-card__meta">Diajukan {{ $portfolio->submitted_at->locale('id')->translatedFormat('j M Y') }}</p>
              @elseif ($rejected)
                <p class="portfolio-card__reason"><strong>Alasan:</strong> {{ $portfolio->rejection_reason }}</p>
              @endif
              <div class="portfolio-card__actions">
                @if ($publiclyVisible && $portfolio->status === PortfolioStatus::Approved)
                  <a href="{{ route('portfolio.public.show', $portfolio->id) }}" class="btn btn-secondary btn-sm">Lihat halaman publik</a>
                @endif
                <a href="{{ route('portfolio.edit', $portfolio) }}" class="btn btn-secondary btn-sm">{{ $rejected ? 'Perbaiki' : 'Ubah' }}</a>
                <form method="POST" action="{{ route('portfolio.destroy', $portfolio) }}" data-confirm="Hapus portofolio ini beserta semua fotonya?">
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
