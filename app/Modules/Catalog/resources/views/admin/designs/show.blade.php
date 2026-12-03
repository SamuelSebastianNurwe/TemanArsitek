@extends('shared::layouts.admin')

@section('title', 'Tinjau '.$design->title)
@section('page_title', 'Tinjau Desain')
@section('page_subtitle', 'Periksa foto dan deskripsi sebelum memutuskan')

@php
  use App\Modules\Catalog\Enums\DesignStatus;

  $architect = $design->architectProfile;
  $status = $design->status;
  $isPublished = $status === DesignStatus::Published;
  $isHidden = $status === DesignStatus::Hidden;
  $specs = array_filter([
      'Luas bangunan' => $design->building_area !== null ? $design->building_area.' m²' : null,
      'Luas tanah' => $design->land_area !== null ? $design->land_area.' m²' : null,
      'Jumlah lantai' => $design->floors,
      'Kamar tidur' => $design->bedrooms,
      'Kamar mandi' => $design->bathrooms,
  ], fn ($value) => $value !== null);
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('catalog.admin.designs.index') }}">Moderasi Desain</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $design->title }}</span>
  </nav>

  @error('status')
    <x-alert type="error" class="page-flash"><x-icon name="alert" /><span>{{ $message }}</span></x-alert>
  @enderror

  <div class="two-col two-col--aside-right">
    <div class="page-stack">
      <section class="card" aria-labelledby="gallery-title">
        <h2 id="gallery-title" class="section-title" style="margin-bottom: 14px">Foto ({{ $design->images->count() }})</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px">
          @foreach ($design->images as $image)
            <figure style="margin: 0">
              <img src="{{ $image->publicUrl() }}" alt="{{ $image->caption ?: $design->title.' foto '.$loop->iteration }}" loading="lazy" style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 8px">
              @if ($image->caption)
                <figcaption class="text-muted text-small" style="margin-top: 6px">{{ $image->caption }}</figcaption>
              @endif
            </figure>
          @endforeach
        </div>
      </section>

      <section class="card" aria-labelledby="design-title">
        <h2 id="design-title" class="profile-head__name">{{ $design->title }}</h2>
        <div style="margin: 8px 0 16px"><x-status-badge :status="$status" /></div>

        <dl class="info-grid">
          <div><dt>Kategori</dt><dd>{{ $design->category->name }}</dd></div>
          <div><dt>Kisaran harga</dt><dd>{{ $design->priceLabel() }}</dd></div>
          @foreach ($specs as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
          @endforeach
        </dl>

        <hr class="divider">

        <h3 class="text-muted text-small" style="font-weight: 500; margin-bottom: 6px">Deskripsi</h3>
        <p class="prose">{{ filled($design->description) ? $design->description : '—' }}</p>
      </section>
    </div>

    <div class="page-stack">
      <section class="card" aria-labelledby="architect-title">
        <h2 id="architect-title" class="section-title" style="margin-bottom: 14px">Arsitek</h2>
        <div class="person">
          <x-avatar :name="$architect->user->name" :src="$architect->photoPublicUrl()" size="md" />
          <div>
            <a href="{{ route('admin.architects.show', $architect) }}" class="person__name">{{ $architect->user->name }}</a>
            <span class="person__email">{{ $architect->user->email }}</span>
          </div>
        </div>
        <div class="decision-row" style="margin-top: 14px">
          <span class="text-muted">Verifikasi</span>
          <x-status-badge :status="$architect->verification_status" />
        </div>
      </section>

      <section class="card" aria-labelledby="decision-title">
        <h2 id="decision-title" class="section-title" style="margin-bottom: 18px">Moderasi desain</h2>
        <div class="decision-row">
          <span class="text-muted">Status saat ini</span>
          <x-status-badge :status="$status" />
        </div>

        @if ($isPublished)
          <div class="decision-actions">
            <a href="#form-sembunyikan" class="btn btn-danger-outline btn-block" data-modal-open="modal-sembunyikan">
              <x-icon name="x" size="sm" /> Sembunyikan
            </a>
          </div>
          <p class="form-hint" style="margin-top: 14px">Menyembunyikan wajib disertai alasan.</p>

          <noscript>
            <div id="form-sembunyikan" style="margin-top: 18px">
              @include('catalog::admin.designs.hide-form', ['action' => route('catalog.admin.designs.hide', $design), 'inModal' => false])
            </div>
          </noscript>
        @elseif ($isHidden)
          <div class="decision-actions">
            <form method="POST" action="{{ route('catalog.admin.designs.restore', $design) }}">
              @csrf
              <button type="submit" class="btn btn-primary btn-block"><x-icon name="check" size="sm" /> Pulihkan</button>
            </form>
          </div>
          <p class="text-muted text-small" style="margin-top: 16px">Desain disembunyikan dari publik.</p>
          @if ($design->hidden_reason)
            <p class="timeline__reason" style="margin-top: 10px">“{{ $design->hidden_reason }}”</p>
          @endif
          @if ($design->hidden_at)
            <p class="text-muted text-small" style="margin-top: 10px">
              Disembunyikan {{ $design->hidden_at->translatedFormat('j M Y, H.i') }}@if ($design->hider) oleh {{ $design->hider->name }}@endif.
            </p>
          @endif
        @else
          <p class="text-muted text-small" style="margin-top: 16px">Desain masih berupa draf dan belum tampil ke publik.</p>
        @endif
      </section>
    </div>
  </div>

  @if ($isPublished)
    <x-modal id="modal-sembunyikan" :title="'Sembunyikan desain '.$design->title.'?'" :open="$errors->has('reason')">
      @include('catalog::admin.designs.hide-form', ['action' => route('catalog.admin.designs.hide', $design), 'inModal' => true])
    </x-modal>
  @endif
@endsection
