@extends('shared::layouts.admin')

@section('title', 'Tinjau '.$profile->user->name)
@section('page_title', 'Tinjau Arsitek')
@section('page_subtitle', 'Periksa data sebelum memutuskan')

@php
  use App\Modules\Architect\Enums\VerificationStatus;

  $status = $profile->verification_status;
  $isPending = $status === VerificationStatus::Pending;
  $statusNote = match ($status) {
      VerificationStatus::Draft => 'Profil ini belum diajukan oleh arsitek.',
      VerificationStatus::Verified => 'Profil sudah terverifikasi dan tampil ke publik.',
      VerificationStatus::Rejected => 'Profil ditolak. Menunggu arsitek memperbaiki dan mengajukan ulang.',
      default => null,
  };
  $value = fn ($v, $suffix = '') => filled($v) ? $v.$suffix : '—';
  $rejectForm = [
      'action' => route('admin.architects.reject', $profile),
      'intro' => 'Alasan akan dikirim ke arsitek supaya ia bisa memperbaiki data lalu mengajukan ulang.',
      'placeholder' => 'mis. Foto profil belum ada dan pengalaman belum dijelaskan.',
      'submitLabel' => 'Tolak Verifikasi',
  ];
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('admin.architects') }}">Kelola Arsitek</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">{{ $profile->user->name }}</span>
  </nav>

  @error('verification_status')
    <x-alert type="error" class="page-flash"><x-icon name="alert" /><span>{{ $message }}</span></x-alert>
  @enderror

  <div class="two-col two-col--aside-right">
    <section class="card" aria-labelledby="architect-name">
      <div class="profile-head">
        <x-avatar :name="$profile->user->name" :src="$profile->photoPublicUrl()" size="lg" />
        <div style="min-width: 0">
          <h2 id="architect-name" class="profile-head__name">{{ $profile->user->name }}</h2>
          <p class="text-muted" style="overflow-wrap: anywhere">{{ $profile->user->email }}</p>
          <div style="margin-top: 8px"><x-status-badge :status="$status" /></div>
        </div>
      </div>

      <hr class="divider">

      <dl class="info-grid">
        <div><dt>Keahlian</dt><dd>{{ $value($profile->specialization) }}</dd></div>
        <div><dt>Kota domisili</dt><dd>{{ $value($profile->city) }}</dd></div>
        <div><dt>Pengalaman</dt><dd>{{ $value($profile->experience_years, ' tahun') }}</dd></div>
        <div><dt>Telepon</dt><dd>{{ $value($profile->phone) }}</dd></div>
        <div><dt>Bergabung</dt><dd>{{ $profile->user->created_at?->translatedFormat('M Y') ?? '—' }}</dd></div>
        <div><dt>Status akun</dt><dd><x-status-badge :status="$profile->user->status" /></dd></div>
      </dl>

      <hr class="divider">

      <h3 class="text-muted text-small" style="font-weight: 500; margin-bottom: 6px">Bio</h3>
      <p class="prose">{{ $value($profile->bio) }}</p>

      <hr class="divider">

      <a href="{{ route('admin-dashboard.portfolios.index', ['search' => $profile->user->email]) }}" class="btn btn-secondary btn-sm">Lihat portofolio arsitek ini</a>
    </section>

    <div class="page-stack">
      <section class="card" aria-labelledby="decision-title">
        <h2 id="decision-title" class="section-title" style="margin-bottom: 18px">Keputusan verifikasi</h2>
        <div class="decision-row">
          <span class="text-muted">Status saat ini</span>
          <x-status-badge :status="$status" />
        </div>
        <div class="decision-row">
          <span class="text-muted">Diajukan</span>
          <strong>{{ $profile->submitted_at?->translatedFormat('j M Y, H.i') ?? '—' }}</strong>
        </div>

        @if ($isPending)
          <div class="decision-actions">
            <form method="POST" action="{{ route('admin.architects.approve', $profile) }}">
              @csrf
              <button type="submit" class="btn btn-primary btn-block"><x-icon name="check" size="sm" /> Setujui</button>
            </form>
            <a href="#form-tolak" class="btn btn-danger-outline btn-block" data-modal-open="modal-tolak">
              <x-icon name="x" size="sm" /> Tolak
            </a>
          </div>
          <p class="form-hint" style="margin-top: 14px">Penolakan wajib disertai alasan. Setiap keputusan dicatat di log.</p>

          <noscript>
            <div id="form-tolak" style="margin-top: 18px">
              @include('admin-dashboard::partials.reject-form', $rejectForm + ['inModal' => false])
            </div>
          </noscript>
        @elseif ($statusNote)
          <p class="text-muted text-small" style="margin-top: 16px">{{ $statusNote }}</p>
        @endif
      </section>

      <section class="card" aria-labelledby="history-title">
        <h2 id="history-title" class="section-title" style="margin-bottom: 14px">Riwayat keputusan</h2>
        @if ($profile->verificationLogs->isEmpty())
          <p class="text-muted text-small">Belum ada keputusan.</p>
        @else
          <ol class="timeline">
            @foreach ($profile->verificationLogs as $log)
              <li>
                <div class="timeline__meta">
                  <span @class(['badge', 'badge--'.$log->decision->badgeVariant()])>{{ $log->decision->label() }}</span>
                  <span>{{ $log->decided_at->translatedFormat('j M Y, H.i') }}</span>
                  <span>oleh {{ $log->admin->name }}</span>
                </div>
                @if ($log->reason)
                  <p class="timeline__reason">“{{ $log->reason }}”</p>
                @endif
              </li>
            @endforeach
          </ol>
        @endif
      </section>
    </div>
  </div>

  @if ($isPending)
    <x-modal id="modal-tolak" :title="'Tolak verifikasi '.$profile->user->name.'?'" :open="$errors->has('reason')">
      @include('admin-dashboard::partials.reject-form', $rejectForm + ['inModal' => true])
    </x-modal>
  @endif
@endsection
