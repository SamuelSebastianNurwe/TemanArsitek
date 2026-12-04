@extends('shared::layouts.public')

@php
  use App\Modules\Catalog\Support\Rupiah;
  use App\Modules\Payment\Enums\PayableType;

  $isBooking = $payable->type === PayableType::Booking;
  $sourceRoute = $isBooking ? route('booking.show', $payable->id) : route('consultation.show', $payable->id);
  $pageTitle = $payable->dueStage ? 'Bayar '.$payable->dueStage->label() : 'Pembayaran';
  $amount = $payable->amountDue();
  $amountLabel = $amount === null ? null : Rupiah::format($amount);
  $maxMb = intdiv((int) config('teman_arsitek.uploads.max_image_kb'), 1024);
@endphp

@section('title', $pageTitle)

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('payment.client.index') }}">Pembayaran</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $pageTitle }}</span>
  </nav>

  <div class="page-stack">
    <div>
      <h1 class="page-title">{{ $pageTitle }}</h1>
      <p class="page-subtitle"><a href="{{ $sourceRoute }}">Kembali ke {{ $isBooking ? 'pesanan' : 'konsultasi' }}</a></p>
    </div>

    @error('status')
      <x-alert type="danger"><span>{{ $message }}</span></x-alert>
    @enderror

    @if ($payable->onHold)
      <x-alert type="warning"><x-icon name="alert" /><span>Pesanan sedang dalam sengketa. Pembayaran ditunda sampai admin memutuskan.</span></x-alert>
    @elseif ($payable->dueStage === null)
      <x-alert type="info"><x-icon name="alert" /><span>Tidak ada tagihan yang perlu dibayar untuk transaksi ini.</span></x-alert>
    @elseif ($hasPending)
      <x-alert type="info"><x-icon name="alert" /><span>Bukti pembayaran sebelumnya masih diverifikasi admin.</span></x-alert>
    @endif

    @if ($payable->dueStage !== null)
      <section class="card" aria-labelledby="bill-title">
        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
          <span class="badge badge--neutral">{{ $payable->reference }}</span>
          <span class="badge badge--neutral">{{ $payable->dueStage->label() }}</span>
        </div>
        <h2 id="bill-title" class="section-title">{{ $payable->title }}</h2>
        <dl class="info-grid" style="margin-top: 12px">
          <div><dt>Arsitek</dt><dd>{{ $payable->architectName }}</dd></div>
          <div><dt>Total</dt><dd>{{ Rupiah::format((int) $payable->total) }}</dd></div>
          <div><dt>Tahap</dt><dd>{{ $payable->dueStage->label() }}</dd></div>
        </dl>
        <p class="text-muted text-small" style="margin-top: 12px">Nominal yang harus ditransfer</p>
        <p class="public-price">{{ $amountLabel }}</p>
        <p>Transfer tepat {{ $amountLabel }} dan tulis {{ $payable->reference }} di berita transfer.</p>
        <ul style="margin-top: 12px">
          @foreach ($bankAccounts as $account)
            <li><strong>{{ $account['bank'] }}</strong> {{ $account['number'] }} a.n. {{ $account['holder'] }}</li>
          @endforeach
        </ul>
      </section>
    @endif

    @if ($history->isNotEmpty())
      <section class="card" aria-labelledby="history-title">
        <h2 id="history-title" class="section-title" style="margin-bottom: 14px">Riwayat Bukti</h2>
        <ul class="page-stack">
          @foreach ($history as $item)
            <li>
              <x-status-badge :status="$item->status" />
              {{ $item->stage->label() }} · {{ Rupiah::format($item->amount) }}
              · {{ $item->created_at->locale('id')->translatedFormat('d F Y') }}
              @if ($item->rejection_reason)
                <p class="text-small">Alasan penolakan: {{ $item->rejection_reason }}</p>
              @endif
            </li>
          @endforeach
        </ul>
      </section>
    @endif

    @if ($payable->isPayable() && ! $hasPending)
      <section class="card" aria-labelledby="upload-title">
        <h2 id="upload-title" class="section-title" style="margin-bottom: 14px">Unggah Bukti Transfer</h2>
        <form method="POST" action="{{ route($storeRoute, $payable->id) }}" enctype="multipart/form-data" novalidate>
          @csrf
          <x-form.input name="sender_bank" label="Bank pengirim" required maxlength="60" placeholder="Contoh: Bank BCA" />
          <x-form.input name="sender_account_name" label="Nama pemilik rekening" required maxlength="100" />
          <x-form.input name="transferred_on" label="Tanggal transfer" type="date" required :value="now()->toDateString()" max="{{ now()->toDateString() }}" />
          <div class="form-group">
            <label for="proof">Bukti transfer (JPG atau PNG, maksimal {{ $maxMb }} MB)<span class="form-required" aria-hidden="true">*</span></label>
            <input type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,image/jpeg,image/png" @class(['is-invalid' => $errors->has('proof')])>
            <x-form.error name="proof" />
          </div>
          <button type="submit" class="btn btn-primary">Kirim Bukti Pembayaran</button>
        </form>
      </section>
    @endif
  </div>
@endsection
