@extends('shared::layouts.public')

@section('title', 'Ajukan Konsultasi')

@php
  $selectedPackage = (string) old('service_id', $packages->count() === 1 ? $packages->first()->id : '');
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('architect.public.show', $architect->id) }}">{{ $architect->user->name }}</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Ajukan Konsultasi</span>
  </nav>

  <div class="page-stack">
    <div>
      <h1 class="page-title">Ajukan Konsultasi</h1>
      <p class="page-subtitle">Konsultasi berbayar langsung dengan {{ $architect->user->name }}.</p>
    </div>

    <section class="card" aria-label="Arsitek tujuan">
      <div class="public-card__person">
        <x-avatar :name="$architect->user->name" :src="$architect->photoPublicUrl()" size="sm" />
        <div>
          <p class="public-card__title">{{ $architect->user->name }}</p>
          <p class="text-muted text-small">{{ $architect->location?->label() ?? $architect->city }}</p>
        </div>
      </div>
    </section>

    @if ($packages->isEmpty())
      <x-empty-state title="Arsitek ini belum membuka konsultasi berbayar." icon="chat">
        <a href="{{ route('consultation.quick.create', ['arsitek' => $architect->id]) }}">Tanya Singkat</a>
      </x-empty-state>
    @else
      <x-alert type="info">
        <x-icon name="info" />
        <span>
          @if ($requirePayment)
            Setelah arsitek menerima, Anda membayar DP {{ (int) config('teman_arsitek.payment.down_payment_percent') }}% lewat transfer bank; percakapan dibuka setelah pembayaran diverifikasi admin.
          @else
            Percakapan dibuka setelah arsitek menerima pengajuan.
          @endif
        </span>
      </x-alert>

      <form method="POST" action="{{ route('consultation.client.store', $architect->id) }}" novalidate>
        @csrf

        <section class="card" aria-labelledby="consultation-title">
          <h2 id="consultation-title" class="section-title" style="margin-bottom: 20px">Detail Konsultasi</h2>

          <fieldset class="fieldset-reset">
            <legend class="form-label">Paket konsultasi<span class="form-required" aria-hidden="true">*</span></legend>
            @foreach ($packages as $package)
              <label class="radio-row">
                <input type="radio" name="service_id" value="{{ $package->id }}" @checked($selectedPackage === (string) $package->id)>
                {{ $package->name }} · {{ $package->priceLabel() }}
              </label>
            @endforeach
            <x-form.error name="service_id" />
          </fieldset>

          <div style="margin-top: 16px">
            <x-form.input name="topic" label="Topik" required maxlength="{{ config('teman_arsitek.consultation.topic_max_length') }}" placeholder="Contoh: Renovasi rumah dua lantai" />
          </div>

          <div style="margin-top: 16px">
            <x-form.textarea name="message" label="Kebutuhan Anda" required rows="6" maxlength="{{ config('teman_arsitek.consultation.message_max_length') }}" placeholder="Jelaskan kebutuhan Anda" />
          </div>

          <div class="form-actions" style="margin-top: 24px">
            <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
          </div>
        </section>
      </form>
    @endif
  </div>
@endsection
