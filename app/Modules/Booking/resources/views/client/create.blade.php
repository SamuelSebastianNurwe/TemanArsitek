@extends('shared::layouts.public')

@section('title', 'Pesan Jasa Arsitek')

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('architect.public.show', $architect->id) }}">{{ $architect->user->name }}</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Pesan Jasa Arsitek</span>
  </nav>

  <div class="page-stack">
    <div>
      <h1 class="page-title">Pesan Jasa Arsitek</h1>
      <p class="page-subtitle">Ajukan proyek kepada {{ $architect->user->name }}.</p>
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
      <x-empty-state title="Arsitek ini belum membuka paket proyek." icon="flag">
        @if (Route::has('consultation.client.create'))
          <a href="{{ route('consultation.client.create', ['architect' => $architect->id]) }}">Ajukan konsultasi</a>
        @endif
      </x-empty-state>
    @else
      <x-alert type="info">
        <x-icon name="info" />
        <span>Harga paket adalah acuan. Arsitek akan mengirim penawaran nominal, lingkup, dan durasi. Anda membayar DP 50% setelah menyetujui penawaran.</span>
      </x-alert>

      <form method="POST" action="{{ route('booking.client.store', $architect->id) }}" novalidate>
        @csrf

        <section class="card" aria-labelledby="booking-title">
          <h2 id="booking-title" class="section-title" style="margin-bottom: 20px">Detail Pesanan</h2>

          <fieldset class="fieldset-reset">
            <legend class="form-label">Paket proyek<span class="form-required" aria-hidden="true">*</span></legend>
            @foreach ($packages as $package)
              <label class="radio-row">
                <input type="radio" name="service_id" value="{{ $package->id }}" @checked($selectedPackage === (string) $package->id)>
                <span>
                  {{ $package->name }} · {{ $package->priceLabel() }}
                  @if ($package->description)
                    <span class="text-muted text-small" style="display: block">{{ $package->description }}</span>
                  @endif
                </span>
              </label>
            @endforeach
            <x-form.error name="service_id" />
          </fieldset>

          @if ($design)
            <div class="card" style="margin-top: 16px">
              <p class="text-muted text-small">Desain terpilih</p>
              <div class="public-card__person">
                @if ($design->coverUrl())
                  <img src="{{ $design->coverUrl() }}" alt="{{ $design->title }}" width="64" height="64" style="object-fit: cover; border-radius: 8px">
                @endif
                <p class="public-card__title">{{ $design->title }}</p>
              </div>
              <input type="hidden" name="design_id" value="{{ $design->id }}">
              <a href="{{ route('booking.client.create', ['architectProfile' => $architect->id]) }}" class="text-small">Hapus pilihan desain</a>
              <x-form.error name="design_id" />
            </div>
          @endif

          <div style="margin-top: 16px">
            <x-form.input name="site_location" label="Lokasi lahan" required maxlength="150" placeholder="Contoh: Kota Bandung, Antapani" />
          </div>
          <div style="margin-top: 16px">
            <x-form.input name="land_area" label="Luas lahan (m²)" type="number" min="1" inputmode="numeric" />
          </div>
          <div style="margin-top: 16px">
            <x-form.input name="building_area" label="Luas bangunan (m²)" type="number" min="1" inputmode="numeric" />
          </div>
          <div style="margin-top: 16px">
            <x-form.input name="budget" label="Anggaran (Rp)" inputmode="numeric" placeholder="Contoh: Rp 150.000.000" />
          </div>
          <div style="margin-top: 16px">
            <x-form.textarea name="requirements" label="Kebutuhan proyek" required rows="6" maxlength="{{ config('teman_arsitek.booking.text_max_length') }}" placeholder="Jelaskan kebutuhan proyek Anda" />
          </div>

          <div class="form-actions" style="margin-top: 24px">
            <button type="submit" class="btn btn-primary">Kirim Pesanan</button>
          </div>
        </section>
      </form>
    @endif
  </div>
@endsection
