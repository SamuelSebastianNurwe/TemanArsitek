@extends('shared::layouts.admin')

@section('title', 'Tinjau '.$portfolio->title)
@section('page_title', 'Tinjau Portofolio')
@section('page_subtitle', 'Periksa semua foto sebelum memutuskan')

@php
  use App\Modules\Portfolio\Enums\PortfolioStatus;

  $architect = $portfolio->architectProfile;
  $status = $portfolio->status;
  $isPending = $status === PortfolioStatus::Pending;
  $statusNote = match ($status) {
      PortfolioStatus::Approved => 'Portofolio disetujui'.($architect->isPubliclyVisible() ? ' dan tampil ke publik.' : ', tetapi baru tampil ke publik setelah arsiteknya terverifikasi.'),
      PortfolioStatus::Rejected => 'Portofolio ditolak. Menunggu arsitek memperbaiki dan mengajukan ulang.',
      default => null,
  };
  $rejectForm = [
      'action' => route('admin-dashboard.portfolios.reject', $portfolio),
      'intro' => 'Alasan akan dikirim ke arsitek supaya ia bisa memperbaiki portofolio lalu mengajukan ulang.',
      'placeholder' => 'mis. Foto terlalu buram dan lokasi proyek tidak jelas.',
      'submitLabel' => 'Tolak Portofolio',
  ];
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('admin-dashboard.portfolios.index') }}">Moderasi Portofolio</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $portfolio->title }}</span>
  </nav>

  @error('status')
    <x-alert type="error" class="page-flash"><x-icon name="alert" /><span>{{ $message }}</span></x-alert>
  @enderror

  <div class="two-col two-col--aside-right">
    <div class="page-stack">
      <section class="card" aria-labelledby="gallery-title">
        <h2 id="gallery-title" class="section-title" style="margin-bottom: 14px">Foto ({{ $portfolio->images->count() }})</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px">
          @foreach ($portfolio->images as $image)
            <figure style="margin: 0">
              <img src="{{ $image->publicUrl() }}" alt="{{ $image->caption ?: $portfolio->title.' foto '.$loop->iteration }}" loading="lazy" style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 8px">
              @if ($image->caption)
                <figcaption class="text-muted text-small" style="margin-top: 6px">{{ $image->caption }}</figcaption>
              @endif
            </figure>
          @endforeach
        </div>
      </section>

      <section class="card" aria-labelledby="portfolio-title">
        <h2 id="portfolio-title" class="profile-head__name">{{ $portfolio->title }}</h2>
        <div style="margin: 8px 0 16px"><x-status-badge :status="$status" /></div>

        <dl class="info-grid">
          <div><dt>Jenis bangunan</dt><dd>{{ $portfolio->building_type->label() }}</dd></div>
          <div><dt>Tahun</dt><dd>{{ $portfolio->year }}</dd></div>
          <div><dt>Lokasi</dt><dd>{{ $portfolio->location }}</dd></div>
          <div><dt>Diajukan</dt><dd>{{ $portfolio->submitted_at?->translatedFormat('j M Y, H.i') ?? '—' }}</dd></div>
        </dl>

        <hr class="divider">

        <h3 class="text-muted text-small" style="font-weight: 500; margin-bottom: 6px">Deskripsi</h3>
        <p class="prose">{{ filled($portfolio->description) ? $portfolio->description : '—' }}</p>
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
        <h2 id="decision-title" class="section-title" style="margin-bottom: 18px">Keputusan portofolio</h2>
        <div class="decision-row">
          <span class="text-muted">Status saat ini</span>
          <x-status-badge :status="$status" />
        </div>

        @if ($isPending)
          <div class="decision-actions">
            <form method="POST" action="{{ route('admin-dashboard.portfolios.approve', $portfolio) }}">
              @csrf
              <button type="submit" class="btn btn-primary btn-block"><x-icon name="check" size="sm" /> Setujui</button>
            </form>
            <a href="#form-tolak" class="btn btn-danger-outline btn-block" data-modal-open="modal-tolak">
              <x-icon name="x" size="sm" /> Tolak
            </a>
          </div>
          <p class="form-hint" style="margin-top: 14px">Penolakan wajib disertai alasan.</p>

          <noscript>
            <div id="form-tolak" style="margin-top: 18px">
              @include('admin-dashboard::partials.reject-form', $rejectForm + ['inModal' => false])
            </div>
          </noscript>
        @else
          <p class="text-muted text-small" style="margin-top: 16px">{{ $statusNote }}</p>
          @if ($status === PortfolioStatus::Rejected && $portfolio->rejection_reason)
            <p class="timeline__reason" style="margin-top: 10px">“{{ $portfolio->rejection_reason }}”</p>
          @endif
          @if ($portfolio->reviewed_at)
            <p class="text-muted text-small" style="margin-top: 10px">
              Diputuskan {{ $portfolio->reviewed_at->translatedFormat('j M Y, H.i') }}@if ($portfolio->reviewer) oleh {{ $portfolio->reviewer->name }}@endif.
            </p>
          @endif
        @endif
      </section>
    </div>
  </div>

  @if ($isPending)
    <x-modal id="modal-tolak" :title="'Tolak portofolio '.$portfolio->title.'?'" :open="$errors->has('reason')">
      @include('admin-dashboard::partials.reject-form', $rejectForm + ['inModal' => true])
    </x-modal>
  @endif
@endsection
