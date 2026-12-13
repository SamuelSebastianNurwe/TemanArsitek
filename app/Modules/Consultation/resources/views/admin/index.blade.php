@extends('shared::layouts.admin')

@section('title', 'Konsultasi')
@section('page_title', 'Konsultasi')
@section('page_subtitle', 'Pantau konsultasi berbayar. Isi percakapan tidak ditampilkan.')

@php
  use App\Modules\Catalog\Support\Rupiah;
  use App\Modules\Consultation\Http\Requests\AdminConsultationIndexRequest;

  $tabs = collect($statuses)
      ->map(fn ($status) => ['value' => $status->value, 'label' => $status->label(), 'count' => $counts[$status->value]])
      ->push(['value' => AdminConsultationIndexRequest::ALL_STATUSES, 'label' => 'Semua', 'count' => $counts['all']])
      ->all();
@endphp

@section('content')
  @error('status')
    <x-alert type="danger"><span>{{ $message }}</span></x-alert>
  @enderror

  <div class="toolbar">
    <x-search-box placeholder="Cari nama klien atau arsitek…" :keep="['status']" />
    <x-filter-tabs param="status" :current="$current" :tabs="$tabs" label="Saring status konsultasi" />
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="chat">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="request('search') ? 'Tidak ada konsultasi yang cocok dengan pencarian.' : 'Belum ada konsultasi di tab ini.'" icon="chat" />
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar konsultasi berbayar</caption>
        <thead>
          <tr>
            <th scope="col">Klien</th>
            <th scope="col">Arsitek</th>
            <th scope="col" class="cell-hide-mobile">Paket</th>
            <th scope="col" class="cell-hide-mobile">Harga</th>
            <th scope="col" class="cell-hide-mobile">DP</th>
            <th scope="col">Status</th>
            <th scope="col" class="cell-hide-mobile">Diajukan</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $consultation)
            <tr>
              <td class="cell-primary" data-label="Klien"><span class="person__name">{{ $consultation->client->name }}</span></td>
              <td data-label="Arsitek">{{ $consultation->architectProfile->user->name }}</td>
              <td data-label="Paket" class="cell-hide-mobile">{{ $consultation->package_name }}</td>
              <td data-label="Harga" class="cell-hide-mobile text-muted">{{ $consultation->priceLabel() }}</td>
              <td data-label="DP" class="cell-hide-mobile text-muted">{{ $consultation->downPayment() === null ? '-' : Rupiah::format($consultation->downPayment()) }}</td>
              <td data-label="Status"><x-status-badge :status="$consultation->status" /></td>
              <td data-label="Diajukan" class="cell-hide-mobile text-muted">{{ \App\Modules\Consultation\Support\LocalTime::dateTime($consultation->created_at, 'j M Y H:i') }}</td>
              <td class="cell-action">
                @if (Route::has('payment.admin.payments.index'))
                  <a href="{{ route('payment.admin.payments.index', ['type' => 'consultation', 'status' => 'all', 'search' => 'KSL-'.str_pad($consultation->id, 6, '0', STR_PAD_LEFT)]) }}" class="btn btn-secondary btn-sm">Lihat pembayaran</a>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$items" />
@endsection
