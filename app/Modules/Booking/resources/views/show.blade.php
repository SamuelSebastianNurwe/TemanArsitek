@extends($layout)

@section('title', $booking->code())
@section('page_title', 'Pesanan '.$booking->code())

@php
  $architectName = $booking->architectProfile->user->name;
  $brief = array_filter([
      'Lokasi lahan' => $booking->site_location,
      'Luas lahan' => $booking->land_area !== null ? $booking->land_area.' m²' : null,
      'Luas bangunan' => $booking->building_area !== null ? $booking->building_area.' m²' : null,
      'Anggaran' => $booking->budget !== null ? \App\Modules\Catalog\Support\Rupiah::format($booking->budget) : null,
  ], fn ($value) => $value !== null);
@endphp

@section('content')
  <div class="page-stack">
    @include('booking::partials.stepper')

    @if ($booking->status === \App\Modules\Booking\Enums\BookingStatus::Completed && $booking->client_id === auth()->id() && Route::has('engagement.reviews.edit'))
      <x-alert type="success">
        <span>Pesanan selesai. Bagikan pengalaman Anda bersama {{ $architectName }}.</span>
        <a href="{{ route('engagement.reviews.edit', $booking->architect_id) }}" class="btn btn-primary btn-sm">Beri ulasan</a>
      </x-alert>
    @endif

    <header class="card">
      <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
        <span class="badge badge--neutral">{{ $booking->code() }}</span>
        <x-status-badge :status="$booking->status" />
      </div>
      <h1 class="page-title">{{ $booking->package_name }}</h1>
      <p class="text-muted">
        {{ $booking->package_price_label }}
        @if ($booking->design_title) · Desain: {{ $booking->design_title }}@endif
      </p>
      <dl class="info-grid" style="margin-top: 12px">
        <div><dt>Arsitek</dt><dd>{{ $architectName }}</dd></div>
        <div><dt>Klien</dt><dd>{{ $booking->client->name }}</dd></div>
        <div><dt>Diajukan</dt><dd>{{ $booking->created_at->locale('id')->translatedFormat('d F Y') }}</dd></div>
      </dl>
    </header>

    <section class="card" aria-labelledby="brief-title">
      <h2 id="brief-title" class="section-title" style="margin-bottom: 14px">Permintaan Klien</h2>
      <dl class="info-grid">
        @foreach ($brief as $label => $value)
          <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
      </dl>
      <p style="margin-top: 12px; white-space: pre-line">{{ $booking->requirements }}</p>
    </section>

    @if ($booking->offer_amount !== null)
      <section class="card" aria-labelledby="offer-title">
        <h2 id="offer-title" class="section-title" style="margin-bottom: 14px">Penawaran Arsitek</h2>
        <p class="public-price">{{ $booking->offerLabel() }}</p>
        @if ($booking->offer_duration_days)
          <p class="text-muted text-small">Durasi pengerjaan {{ $booking->offer_duration_days }} hari</p>
        @endif
        @if ($booking->offer_scope)
          <p style="white-space: pre-line">{{ $booking->offer_scope }}</p>
        @endif
      </section>
    @endif

    @include('booking::partials.actions')

    @include('payment::partials.booking-summary', ['booking' => $booking])

    @include('project-progress::partials.timeline', ['booking' => $booking])
  </div>
@endsection
