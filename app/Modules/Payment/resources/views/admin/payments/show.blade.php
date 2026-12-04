@extends('shared::layouts.admin')

@php
  use App\Modules\Catalog\Support\Rupiah;
  use App\Modules\Payment\Enums\PayableType;
  use App\Modules\Payment\Enums\PaymentStage;
  use App\Modules\Payment\Enums\PaymentStatus;

  $reference = $payment->reference();
  $isSubmitted = $payment->status === PaymentStatus::Submitted;
  $amountLabel = Rupiah::format($payment->amount);
  $heldSettlement = $payment->payableType() === PayableType::Booking && $payment->stage === PaymentStage::Settlement;
  $confirmText = $heldSettlement
      ? "Verifikasi pelunasan {$amountLabel}? Dana ditahan sampai klien mengonfirmasi pekerjaan selesai."
      : "Verifikasi pembayaran {$amountLabel}? Dana akan dicatat siap disalurkan ke arsitek.";
@endphp

@section('title', 'Periksa '.$reference)
@section('page_title', 'Periksa Pembayaran')
@section('page_subtitle', $reference)

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('payment.admin.payments.index') }}">Pembayaran</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $reference }}</span>
  </nav>

  @error('status')
    <x-alert type="error" class="page-flash"><x-icon name="alert" /><span>{{ $message }}</span></x-alert>
  @enderror

  <div class="two-col two-col--aside-right">
    <div class="page-stack">
      <section class="card" aria-labelledby="bill-title">
        <h2 id="bill-title" class="section-title" style="margin-bottom: 14px">Tagihan</h2>
        <dl class="info-grid">
          <div><dt>Kode</dt><dd>{{ $reference }}</dd></div>
          <div><dt>Jenis</dt><dd>{{ $payment->payableType()->label() }}</dd></div>
          <div><dt>Judul</dt><dd>{{ $payable->title }}</dd></div>
          <div><dt>Total kesepakatan</dt><dd>{{ Rupiah::format((int) $payable->total) }}</dd></div>
          <div><dt>Tahap</dt><dd>{{ $payment->stage->label() }}</dd></div>
          <div><dt>Nominal seharusnya</dt><dd>{{ Rupiah::format($expectedAmount) }}</dd></div>
          <div><dt>Klien</dt><dd>{{ $payment->client->name }}</dd></div>
          <div><dt>Arsitek</dt><dd>{{ $payment->architectProfile->user->name }}</dd></div>
        </dl>
        @if ($payment->payableType() === PayableType::Booking)
          <p class="text-small" style="margin-top: 12px"><a href="{{ route('booking.show', $payment->booking_id) }}">Buka halaman pesanan</a></p>
        @endif
      </section>

      <section class="card" aria-labelledby="sender-title">
        <h2 id="sender-title" class="section-title" style="margin-bottom: 14px">Data pengirim</h2>
        <dl class="info-grid">
          <div><dt>Nominal tercatat</dt><dd>{{ $amountLabel }}</dd></div>
          <div><dt>Bank pengirim</dt><dd>{{ $payment->sender_bank }}</dd></div>
          <div><dt>Nama rekening</dt><dd>{{ $payment->sender_account_name }}</dd></div>
          <div><dt>Tanggal transfer</dt><dd>{{ $payment->transferred_on->locale('id')->translatedFormat('d F Y') }}</dd></div>
          <div><dt>Diajukan</dt><dd>{{ $payment->created_at->locale('id')->translatedFormat('d F Y H:i') }}</dd></div>
        </dl>
        <h3 class="text-muted text-small" style="font-weight: 500; margin: 16px 0 8px">Bukti transfer</h3>
        <a href="{{ route('payment.proofs.show', $payment->id) }}" target="_blank" rel="noopener">
          <img src="{{ route('payment.proofs.show', $payment->id) }}" alt="Bukti transfer {{ $reference }}" loading="lazy" style="max-width: 100%; max-height: 480px; border-radius: 8px">
        </a>
        <p class="text-small" style="margin-top: 8px"><a href="{{ route('payment.proofs.show', $payment->id) }}" target="_blank" rel="noopener">Buka bukti di tab baru</a></p>
      </section>

      <section class="card" aria-labelledby="history-title">
        <h2 id="history-title" class="section-title" style="margin-bottom: 14px">Riwayat pembayaran</h2>
        <ul class="page-stack">
          @foreach ($history as $item)
            <li>
              <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center">
                <strong>{{ $item->stage->label() }}</strong>
                <span>{{ Rupiah::format($item->amount) }}</span>
                <x-status-badge :status="$item->status" />
                <span class="text-muted text-small">{{ $item->created_at->locale('id')->translatedFormat('j M Y H:i') }}</span>
                @if ($item->id === $payment->id)
                  <span class="text-small">(pembayaran ini)</span>
                @else
                  <a href="{{ route('payment.admin.payments.show', $item->id) }}" class="text-small">Periksa</a>
                @endif
              </div>
              @if ($item->rejection_reason)
                <p class="text-small">Alasan penolakan: {{ $item->rejection_reason }}</p>
              @endif
            </li>
          @endforeach
        </ul>
      </section>
    </div>

    <div class="page-stack">
      <section class="card" aria-labelledby="decision-title">
        <h2 id="decision-title" class="section-title" style="margin-bottom: 18px">Keputusan</h2>
        <div class="decision-row">
          <span class="text-muted">Status saat ini</span>
          <x-status-badge :status="$payment->status" />
        </div>

        @if ($isSubmitted)
          <div class="decision-actions">
            <form method="POST" action="{{ route('payment.admin.payments.verify', $payment->id) }}" data-confirm="{{ $confirmText }}">
              @csrf
              <button type="submit" class="btn btn-primary btn-block"><x-icon name="check" size="sm" /> Verifikasi</button>
            </form>
            <a href="#form-tolak" class="btn btn-danger-outline btn-block" data-modal-open="modal-tolak">
              <x-icon name="x" size="sm" /> Tolak
            </a>
          </div>
          <p class="form-hint" style="margin-top: 14px">Penolakan wajib disertai alasan. Klien lalu mengunggah bukti baru.</p>

          <noscript>
            <div id="form-tolak" style="margin-top: 18px">
              @include('payment::admin.payments.partials.reject-form', ['inModal' => false])
            </div>
          </noscript>
        @else
          @if ($payment->status === PaymentStatus::Rejected && $payment->rejection_reason)
            <p class="timeline__reason" style="margin-top: 14px">“{{ $payment->rejection_reason }}”</p>
          @endif
          @if ($payment->reviewed_at)
            <p class="text-muted text-small" style="margin-top: 10px">
              Diputuskan {{ $payment->reviewed_at->locale('id')->translatedFormat('j M Y, H.i') }}@if ($payment->reviewer) oleh {{ $payment->reviewer->name }}@endif.
            </p>
          @endif
          @if ($payment->payout)
            <p class="text-muted text-small" style="margin-top: 10px">Penyaluran dana: {{ $payment->payout->status->label() }}.</p>
          @endif
        @endif
      </section>
    </div>
  </div>

  @if ($isSubmitted)
    <x-modal id="modal-tolak" :title="'Tolak bukti '.$reference.'?'" :open="$errors->has('reason')">
      @include('payment::admin.payments.partials.reject-form', ['inModal' => true])
    </x-modal>
  @endif
@endsection
