@extends('shared::layouts.architect')

@section('title', 'Pesanan Masuk')

@php
  $tabs = collect($filters)
      ->map(fn ($filter) => ['value' => $filter->value, 'label' => $filter->label(), 'count' => $counts[$filter->value]])
      ->all();
@endphp

@section('content')
  <div class="page-stack">
    <div>
      <h1 class="page-title">Pesanan Masuk</h1>
      <p class="page-subtitle">Kirim penawaran atau tolak pesanan klien. Proyek dimulai setelah DP klien diverifikasi admin.</p>
    </div>

    <x-filter-tabs param="filter" :current="$current" :tabs="$tabs" label="Saring status pesanan" />

    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="cart">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state title="Belum ada pesanan di tab ini." icon="cart" />
    @else
      @foreach ($items as $booking)
        <article class="card">
          <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
            <span class="badge badge--neutral">{{ $booking->code() }}</span>
            <x-status-badge :status="$booking->status" />
          </div>

          <p class="public-card__title">{{ $booking->package_name }}</p>
          <p class="text-muted text-small">
            {{ $booking->client->name }} · Lokasi lahan: {{ $booking->site_location }}
            @if ($booking->budget !== null) · Anggaran {{ \App\Modules\Catalog\Support\Rupiah::format($booking->budget) }}@endif
          </p>
          <p class="text-muted text-small">Diperbarui {{ $booking->updated_at->locale('id')->translatedFormat('d F Y H:i') }}</p>

          <div style="margin-top: 12px">
            <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-secondary btn-sm">Buka</a>
          </div>
        </article>
      @endforeach
    @endif

    <x-pagination :paginator="$items" />
  </div>
@endsection
