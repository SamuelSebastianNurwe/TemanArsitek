@extends('shared::layouts.admin')

@section('title', 'Pemesanan')
@section('page_title', 'Pemesanan')
@section('page_subtitle', 'Pantau semua pesanan dan selesaikan sengketa.')

@php
  use App\Modules\Catalog\Support\Rupiah;

  $tabs = collect($statuses)
      ->map(fn ($status) => ['value' => $status->value, 'label' => $status->label(), 'count' => $counts[$status->value]])
      ->prepend(['value' => $allStatuses, 'label' => 'Semua', 'count' => $counts['all']])
      ->all();
@endphp

@section('content')
  <div class="toolbar">
    <x-search-box placeholder="Cari kode, klien, arsitek, atau paket…" :keep="['status']" />
    <x-filter-tabs param="status" :current="$current" :tabs="$tabs" label="Saring status pesanan" />
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="cart">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="request()->filled('search') ? 'Tidak ada pesanan yang cocok.' : 'Belum ada pesanan di tab ini.'" icon="cart" />
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar pesanan</caption>
        <thead>
          <tr>
            <th scope="col">Kode</th>
            <th scope="col">Klien</th>
            <th scope="col" class="cell-hide-mobile">Arsitek</th>
            <th scope="col" class="cell-hide-mobile">Paket</th>
            <th scope="col">Penawaran</th>
            <th scope="col">Status</th>
            <th scope="col" class="cell-hide-mobile">Diperbarui</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $booking)
            <tr>
              <td class="cell-primary" data-label="Kode"><span class="person__name">{{ $booking->code() }}</span></td>
              <td data-label="Klien">{{ $booking->client->name }}</td>
              <td data-label="Arsitek" class="cell-hide-mobile">{{ $booking->architectProfile->user->name }}</td>
              <td data-label="Paket" class="cell-hide-mobile">{{ $booking->package_name }}</td>
              <td data-label="Penawaran">{{ $booking->offerLabel() ?? '—' }}</td>
              <td data-label="Status"><x-status-badge :status="$booking->status" /></td>
              <td data-label="Diperbarui" class="cell-hide-mobile text-muted">{{ $booking->updated_at->locale('id')->translatedFormat('j M Y H:i') }}</td>
              <td class="cell-action">
                <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-secondary btn-sm">Buka</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$items" />
@endsection
