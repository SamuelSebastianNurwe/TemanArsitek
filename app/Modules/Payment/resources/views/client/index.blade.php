@extends('shared::layouts.public')

@section('title', 'Pembayaran')

@php
  use App\Modules\Catalog\Support\Rupiah;
  use App\Modules\Payment\Enums\PayableType;
  use App\Modules\Payment\Services\PaymentQueryService;
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Pembayaran</span>
  </nav>

  <div class="page-stack">
    <div>
      <h1 class="page-title">Pembayaran</h1>
      <p class="page-subtitle">Tagihan yang perlu dibayar dan riwayat transaksi Anda.</p>
    </div>

    @if (count($bills) === 0 && $payments->total() === 0)
      <x-empty-state title="Belum ada tagihan atau transaksi." icon="card" />
    @endif

    @if (count($bills) > 0)
      <section aria-labelledby="bills-title" class="page-stack">
        <h2 id="bills-title" class="section-title">Tagihan</h2>
        @foreach ($bills as $bill)
          @php
            $isPending = isset($pending[PaymentQueryService::pendingKey($bill)]);
            $payRoute = $bill->type === PayableType::Booking ? 'payment.bookings.create' : 'payment.consultations.create';
          @endphp
          <article class="card">
            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
              <span class="badge badge--neutral">{{ $bill->reference }}</span>
              <span class="badge badge--neutral">{{ $bill->dueStage->label() }}</span>
              @if ($isPending)
                <span class="badge badge--warning">Menunggu verifikasi</span>
              @endif
            </div>
            <p class="public-card__title">{{ $bill->title }}</p>
            <p class="text-muted text-small">{{ $bill->architectName }}</p>
            <p class="public-price">{{ Rupiah::format($bill->amountDue()) }}</p>
            @unless ($isPending)
              <div style="margin-top: 12px">
                <a href="{{ route($payRoute, $bill->id) }}" class="btn btn-primary btn-sm">Bayar</a>
              </div>
            @endunless
          </article>
        @endforeach
      </section>
    @endif

    @if ($payments->total() > 0)
      <section aria-labelledby="history-title" class="page-stack">
        <h2 id="history-title" class="section-title">Riwayat</h2>
        @foreach ($payments as $payment)
          <article class="card">
            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
              <span class="badge badge--neutral">{{ $payment->reference() }}</span>
              <span class="badge badge--neutral">{{ $payment->stage->label() }}</span>
              <x-status-badge :status="$payment->status" />
            </div>
            <p class="public-card__title">{{ Rupiah::format($payment->amount) }}</p>
            <p class="text-muted text-small">
              Diunggah {{ $payment->created_at->locale('id')->translatedFormat('d F Y H:i') }}
            </p>
            @if ($payment->rejection_reason)
              <p class="text-small">Alasan penolakan: {{ $payment->rejection_reason }}</p>
            @endif
            @can('viewProof', $payment)
              <p style="margin-top: 8px">
                <a href="{{ route('payment.proofs.show', $payment->id) }}" target="_blank" rel="noopener">Lihat bukti</a>
              </p>
            @endcan
          </article>
        @endforeach
        <x-pagination :paginator="$payments" />
      </section>
    @endif
  </div>
@endsection
