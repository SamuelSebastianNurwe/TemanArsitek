@extends('shared::layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan kondisi platform hari ini')

@php
  use App\Modules\Architect\Enums\VerificationStatus;
  use App\Modules\Portfolio\Enums\PortfolioStatus;

  $maxRegistrations = max(1, max($registrations));
@endphp

@section('content')
  <div class="stat-grid">
    <div class="card stat-card">
      <p class="stat-card__label">Total pengguna</p>
      <p class="stat-card__value">{{ $users['all'] }}</p>
      <p class="stat-card__hint">Klien {{ $users['client'] }} · Arsitek {{ $users['architect'] }} · Admin {{ $users['admin'] }}</p>
    </div>
    <a class="card stat-card" href="{{ route('admin.architects', ['status' => VerificationStatus::Verified->value]) }}">
      <p class="stat-card__label">Arsitek terverifikasi</p>
      <p class="stat-card__value">{{ $architects[VerificationStatus::Verified->value] }}</p>
      <p class="stat-card__hint">Tampil di katalog publik</p>
    </a>
    <a class="card stat-card" href="{{ route('admin.architects') }}">
      <p class="stat-card__label">Arsitek menunggu verifikasi</p>
      <p class="stat-card__value">{{ $architects[VerificationStatus::Pending->value] }}</p>
      <p class="stat-card__hint">Perlu ditinjau</p>
    </a>
    <a class="card stat-card" href="{{ route('admin-dashboard.portfolios.index') }}">
      <p class="stat-card__label">Portofolio menunggu tinjauan</p>
      <p class="stat-card__value">{{ $portfolios[PortfolioStatus::Pending->value] }}</p>
      <p class="stat-card__hint">Disetujui {{ $portfolios[PortfolioStatus::Approved->value] }} · Ditolak {{ $portfolios[PortfolioStatus::Rejected->value] }}</p>
    </a>
  </div>

  @if (count($extra_stats) > 0)
    <div class="stat-grid">
      @foreach ($extra_stats as $stat)
        @if ($stat->url)
          <a class="card stat-card" href="{{ $stat->url }}">
        @else
          <div class="card stat-card">
        @endif
          <p class="stat-card__label">{{ $stat->label }}</p>
          <p class="stat-card__value">{{ $stat->value }}</p>
          @if ($stat->hint)
            <p class="stat-card__hint">{{ $stat->hint }}</p>
          @endif
        @if ($stat->url)
          </a>
        @else
          </div>
        @endif
      @endforeach
    </div>
  @endif

  <div class="dashboard-split">
    <section class="card" aria-labelledby="chart-title">
      <div class="card__header"><h2 class="section-title" id="chart-title">Pendaftaran pengguna — {{ count($registrations) }} bulan terakhir</h2></div>
      <div class="bar-chart" aria-hidden="true">
        @foreach ($registrations as $month => $total)
          <div class="bar-chart__col">
            <span class="bar-chart__number">{{ $total }}</span>
            <span class="bar-chart__bar" style="--value: {{ round($total / $maxRegistrations * 100) }}"></span>
            <span class="bar-chart__label">{{ \Carbon\Carbon::createFromFormat('Y-m-d', $month.'-01')->translatedFormat('M') }}</span>
          </div>
        @endforeach
      </div>
      <table class="sr-only">
        <caption>Jumlah pendaftaran pengguna per bulan</caption>
        <thead><tr><th scope="col">Bulan</th><th scope="col">Pendaftar</th></tr></thead>
        <tbody>
          @foreach ($registrations as $month => $total)
            <tr><th scope="row">{{ \Carbon\Carbon::createFromFormat('Y-m-d', $month.'-01')->translatedFormat('F Y') }}</th><td>{{ $total }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </section>

    <section class="card" aria-labelledby="status-title">
      <div class="card__header"><h2 class="section-title" id="status-title">Arsitek per status</h2></div>
      <ul class="status-list">
        @foreach (VerificationStatus::cases() as $status)
          <li class="status-list__row">
            <span>{{ $status->shortLabel() }}</span>
            <strong>{{ $architects[$status->value] }}</strong>
          </li>
        @endforeach
      </ul>
    </section>
  </div>

  <section class="card" aria-labelledby="queue-title">
    <div class="card__header"><h2 class="section-title" id="queue-title">Antrean tindakan admin</h2></div>
    @if (count($queue) === 0)
      <x-empty-state title="Tidak ada antrean. Semua pengajuan sudah ditinjau." icon="check" />
    @else
      <div class="data-table-wrap">
        <table class="data-table">
          <caption class="sr-only">Antrean tindakan admin, terlama diajukan lebih dulu</caption>
          <thead>
            <tr>
              <th scope="col">Diajukan oleh</th>
              <th scope="col">Jenis</th>
              <th scope="col" class="cell-hide-mobile">Tanggal</th>
              <th scope="col">Status</th>
              <th scope="col"><span class="sr-only">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($queue as $item)
              <tr>
                <td class="cell-primary" data-label="Diajukan oleh">
                  <div class="person">
                    <x-avatar :name="$item->name" :src="$item->photoUrl" size="sm" />
                    <div>
                      <span class="person__name">{{ $item->name }}</span>
                      <span class="person__email">{{ $item->city ?? '—' }}</span>
                    </div>
                  </div>
                </td>
                <td data-label="Jenis">{{ $item->typeLabel }}</td>
                <td data-label="Tanggal" class="cell-hide-mobile text-muted">{{ $item->submittedAt->translatedFormat('j M Y') }}</td>
                <td data-label="Status"><span class="badge badge--warning">Menunggu</span></td>
                <td class="cell-action">
                  <a href="{{ $item->url }}" class="btn btn-sm btn-primary">Tinjau<span class="sr-only"> {{ $item->typeLabel }} oleh {{ $item->name }}</span></a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <p class="text-muted dashboard-note">Semua angka dihitung langsung dari data.</p>
@endsection
