@extends('shared::layouts.architect')

@section('title', 'Dana Saya')

@php
  use App\Modules\Catalog\Support\Rupiah;
@endphp

@section('content')
  <div class="page-stack">
    <div>
      <h1 class="page-title">Dana Saya</h1>
      <p class="page-subtitle">Dana DP dan pelunasan dari klien yang sudah diverifikasi admin.</p>
    </div>

    <section class="card" aria-label="Ringkasan dana">
      <dl class="info-grid">
        <div><dt>Ditahan</dt><dd>{{ Rupiah::format($totals['held']) }}</dd></div>
        <div><dt>Siap disalurkan</dt><dd>{{ Rupiah::format($totals['pending']) }}</dd></div>
        <div><dt>Sudah disalurkan</dt><dd>{{ Rupiah::format($totals['released']) }}</dd></div>
      </dl>
    </section>

    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="wallet">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state title="Belum ada dana yang masuk." icon="wallet" />
    @else
      @foreach ($items as $payout)
        <article class="card">
          <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
            <span class="badge badge--neutral">{{ $payout->payment->reference() }}</span>
            <x-status-badge :status="$payout->status" />
          </div>
          <p class="public-card__title">{{ $payout->payment->stage->label() }} · {{ Rupiah::format($payout->amount) }}</p>
          @if ($payout->released_at)
            <p class="text-muted text-small">
              Disalurkan {{ $payout->released_at->locale('id')->translatedFormat('d F Y') }} · Referensi transfer: {{ $payout->transfer_reference }}
            </p>
          @elseif ($payout->status === \App\Modules\Payment\Enums\PayoutStatus::Held)
            <p class="text-muted text-small">Ditahan sampai klien mengonfirmasi pekerjaan selesai.</p>
          @endif
        </article>
      @endforeach
    @endif

    <x-pagination :paginator="$items" />
  </div>
@endsection
