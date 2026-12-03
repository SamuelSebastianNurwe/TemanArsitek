@extends('shared::layouts.admin')

@section('title', 'Konsultasi')
@section('page_title', 'Konsultasi')
@section('page_subtitle', 'Pantau konsultasi berbayar. Isi percakapan tidak ditampilkan.')

@php
  use App\Modules\Catalog\Support\Rupiah;
  use App\Modules\Consultation\Enums\ConsultationStatus;
  use App\Modules\Consultation\Http\Requests\AdminConsultationIndexRequest;

  $tabs = collect($statuses)
      ->map(fn ($status) => ['value' => $status->value, 'label' => $status->label(), 'count' => $counts[$status->value]])
      ->push(['value' => AdminConsultationIndexRequest::ALL_STATUSES, 'label' => 'Semua', 'count' => $counts['all']])
      ->all();
  $requirePayment = (bool) config('teman_arsitek.consultation.require_payment');
@endphp

@section('content')
  @error('status')
    <x-alert type="danger"><span>{{ $message }}</span></x-alert>
  @enderror

  <div class="toolbar">
    <x-search-box placeholder="Cari nama klien atau arsitek…" :keep="['status']" />
    <x-filter-tabs param="status" :current="$current" :tabs="$tabs" label="Saring status konsultasi" />
  </div>

  @if ($requirePayment)
    <p class="text-muted text-small">Tombol sementara sampai modul Pembayaran tersedia.</p>
  @endif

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
              <td data-label="Diajukan" class="cell-hide-mobile text-muted">{{ $consultation->created_at->locale('id')->translatedFormat('j M Y H:i') }}</td>
              <td class="cell-action">
                @if ($requirePayment && $consultation->status === ConsultationStatus::AwaitingPayment)
                  <form method="POST" action="{{ route('consultation.admin.mark-paid', $consultation->id) }}" data-confirm="Tandai DP konsultasi ini sudah diterima? Gunakan hanya setelah bukti transfer dicek.">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Tandai DP diterima (sementara)</button>
                  </form>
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
