@extends('shared::layouts.admin')

@section('title', 'Pembayaran')
@section('page_title', 'Pembayaran')
@section('page_subtitle', 'Verifikasi bukti transfer DP dan pelunasan.')

@php
  use App\Modules\Catalog\Support\Rupiah;
  use App\Modules\Payment\Enums\PayableType;

  $tabs = collect($statuses)
      ->map(fn ($status) => ['value' => $status->value, 'label' => $status->label(), 'count' => $counts[$status->value]])
      ->push(['value' => $allStatuses, 'label' => 'Semua', 'count' => $counts['all']])
      ->all();
@endphp

@section('content')
  @error('status')
    <x-alert type="danger"><span>{{ $message }}</span></x-alert>
  @enderror

  <div class="toolbar">
    <x-search-box placeholder="Cari klien, arsitek, atau kode (PSN-000012)…" :keep="['status', 'type']" />
    <form method="GET" action="{{ url()->current() }}" class="search-box">
      <label for="type-filter" class="sr-only">Saring jenis pembayaran</label>
      @foreach (['search', 'status'] as $name)
        @if (filled(request($name)))
          <input type="hidden" name="{{ $name }}" value="{{ request($name) }}">
        @endif
      @endforeach
      <select id="type-filter" name="type" onchange="this.form.submit()">
        <option value="">Semua jenis</option>
        @foreach (PayableType::cases() as $type)
          <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
        @endforeach
      </select>
      <noscript><button type="submit" class="btn btn-secondary btn-sm">Terapkan</button></noscript>
    </form>
    <x-filter-tabs param="status" :current="$current" :tabs="$tabs" label="Saring status pembayaran" />
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="card">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="request()->hasAny(['search', 'type']) ? 'Tidak ada pembayaran yang cocok.' : 'Belum ada pembayaran di tab ini.'" icon="card" />
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar bukti pembayaran</caption>
        <thead>
          <tr>
            <th scope="col">Kode</th>
            <th scope="col" class="cell-hide-mobile">Jenis</th>
            <th scope="col">Tahap</th>
            <th scope="col">Klien</th>
            <th scope="col" class="cell-hide-mobile">Arsitek</th>
            <th scope="col">Nominal</th>
            <th scope="col" class="cell-hide-mobile">Tanggal transfer</th>
            <th scope="col" class="cell-hide-mobile">Diajukan</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $payment)
            <tr>
              <td class="cell-primary" data-label="Kode"><span class="person__name">{{ $payment->reference() }}</span></td>
              <td data-label="Jenis" class="cell-hide-mobile">{{ $payment->payableType()->label() }}</td>
              <td data-label="Tahap">{{ $payment->stage->label() }}</td>
              <td data-label="Klien">{{ $payment->client->name }}</td>
              <td data-label="Arsitek" class="cell-hide-mobile">{{ $payment->architectProfile->user->name }}</td>
              <td data-label="Nominal">{{ Rupiah::format($payment->amount) }}</td>
              <td data-label="Tanggal transfer" class="cell-hide-mobile text-muted">{{ $payment->transferred_on->locale('id')->translatedFormat('j M Y') }}</td>
              <td data-label="Diajukan" class="cell-hide-mobile text-muted">{{ $payment->created_at->locale('id')->translatedFormat('j M Y H:i') }}</td>
              <td data-label="Status"><x-status-badge :status="$payment->status" /></td>
              <td class="cell-action">
                <a href="{{ route('payment.admin.payments.show', $payment->id) }}" class="btn btn-secondary btn-sm">Periksa</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$items" />
@endsection
