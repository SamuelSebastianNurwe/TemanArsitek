@extends('shared::layouts.admin')

@section('title', 'Moderasi Portofolio')
@section('page_title', 'Moderasi Portofolio')
@section('page_subtitle', 'Hanya portofolio yang disetujui yang tampil ke publik')

@php
  use App\Modules\AdminDashboard\Http\Requests\PortfolioReviewIndexRequest;
  use App\Modules\Portfolio\Enums\PortfolioStatus;

  $tabs = collect(PortfolioStatus::cases())
      ->map(fn ($status) => ['value' => $status->value, 'label' => $status->shortLabel(), 'count' => $counts[$status->value]])
      ->push(['value' => PortfolioReviewIndexRequest::ALL_STATUSES, 'label' => 'Semua', 'count' => $counts['all']])
      ->all();

  $emptyMessage = match ($currentStatus) {
      PortfolioStatus::Pending->value => 'Tidak ada portofolio yang menunggu tinjauan.',
      PortfolioStatus::Approved->value => 'Belum ada portofolio yang disetujui.',
      PortfolioStatus::Rejected->value => 'Tidak ada portofolio yang ditolak.',
      default => 'Belum ada portofolio yang diajukan.',
  };
@endphp

@section('content')
  <div class="toolbar">
    <x-search-box placeholder="Cari judul, lokasi, atau nama arsitek…" :keep="['status']" />
    <x-filter-tabs param="status" :current="$currentStatus" :tabs="$tabs" label="Saring status portofolio" />
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="image">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="request('search') ? 'Tidak ada portofolio yang cocok dengan pencarian.' : $emptyMessage" icon="image">
        @if (request('search'))
          Coba kata kunci lain atau pilih tab Semua.
        @endif
      </x-empty-state>
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar portofolio</caption>
        <thead>
          <tr>
            <th scope="col">Portofolio</th>
            <th scope="col">Arsitek</th>
            <th scope="col" class="cell-hide-mobile">Diajukan</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $portfolio)
            @php
              $architect = $portfolio->architectProfile;
              $isPending = $portfolio->status === PortfolioStatus::Pending;
            @endphp
            <tr>
              <td class="cell-primary" data-label="Portofolio">
                <div class="person">
                  @if ($portfolio->coverUrl())
                    <img src="{{ $portfolio->coverUrl() }}" alt="" width="48" height="48" loading="lazy" style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px; flex: none">
                  @else
                    <x-icon name="image" />
                  @endif
                  <div>
                    <span class="person__name">{{ $portfolio->title }}</span>
                    <span class="person__email">{{ $portfolio->building_type->label() }} · {{ $portfolio->year }} · {{ $portfolio->location }} · {{ $portfolio->images_count }} foto</span>
                  </div>
                </div>
              </td>
              <td data-label="Arsitek">
                <div class="person">
                  <x-avatar :name="$architect->user->name" :src="$architect->photoPublicUrl()" size="sm" />
                  <div>
                    <span class="person__name">{{ $architect->user->name }}</span>
                    <x-status-badge :status="$architect->verification_status" />
                  </div>
                </div>
              </td>
              <td data-label="Diajukan" class="cell-hide-mobile text-muted">{{ $portfolio->submitted_at?->translatedFormat('j M Y') ?? '—' }}</td>
              <td data-label="Status"><x-status-badge :status="$portfolio->status" /></td>
              <td class="cell-action">
                <a href="{{ route('admin-dashboard.portfolios.show', $portfolio) }}" @class(['btn btn-sm', 'btn-primary' => $isPending, 'btn-secondary' => ! $isPending])>
                  Tinjau<span class="sr-only"> {{ $portfolio->title }}</span>
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$items" />
@endsection
