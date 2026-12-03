@extends('shared::layouts.architect')

@section('title', 'Layanan & Harga')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">Layanan &amp; Harga</h1>
      <p class="page-subtitle">Paket tampil di profil publik Anda. Harga paket proyek adalah acuan; nilai akhir disepakati lewat penawaran.</p>
    </div>
    <a href="{{ route('catalog.packages.create') }}" class="btn btn-primary">Tambah Paket</a>
  </div>

  <div class="page-stack">
    @if ($packages->isEmpty())
      <x-empty-state title="Belum ada paket. Tambahkan paket konsultasi atau paket proyek." icon="image" />
    @else
      <ul class="portfolio-grid">
        @foreach ($packages as $package)
          <li class="card portfolio-card">
            <div class="portfolio-card__body">
              <h2 class="portfolio-card__title">{{ $package->name }}</h2>
              <p class="portfolio-card__meta">{{ $package->type->label() }} · {{ $package->priceLabel() }}</p>
              <p>
                <span @class(['badge', 'badge--success' => $package->is_active, 'badge--neutral' => ! $package->is_active])>{{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</span>
              </p>
              <div class="portfolio-card__actions">
                <a href="{{ route('catalog.packages.edit', $package) }}" class="btn btn-secondary btn-sm">Ubah</a>
                <form method="POST" action="{{ route('catalog.packages.destroy', $package) }}" data-confirm="Hapus paket ini?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                </form>
              </div>
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </div>
@endsection
