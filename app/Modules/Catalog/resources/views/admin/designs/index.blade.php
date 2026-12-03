@extends('shared::layouts.admin')

@section('title', 'Moderasi Desain')
@section('page_title', 'Moderasi Desain')
@section('page_subtitle', 'Desain yang melanggar aturan bisa disembunyikan dari publik')

@php
  use App\Modules\Catalog\Enums\DesignStatus;
  use App\Modules\Catalog\Http\Requests\AdminDesignIndexRequest;

  $tabs = collect([DesignStatus::Published, DesignStatus::Hidden, DesignStatus::Draft])
      ->map(fn ($status) => [
          'value' => $status->value,
          'label' => ['published' => 'Terbit', 'hidden' => 'Disembunyikan', 'draft' => 'Draf'][$status->value],
          'count' => $counts[$status->value],
      ])
      ->push(['value' => AdminDesignIndexRequest::ALL_STATUSES, 'label' => 'Semua', 'count' => $counts['all']])
      ->all();

  $emptyMessage = match ($currentStatus) {
      DesignStatus::Published->value => 'Belum ada desain yang terbit.',
      DesignStatus::Hidden->value => 'Tidak ada desain yang disembunyikan.',
      DesignStatus::Draft->value => 'Tidak ada desain berstatus draf.',
      default => 'Belum ada desain.',
  };
@endphp

@section('content')
  <div class="toolbar">
    <x-search-box placeholder="Cari judul desain atau nama arsitek…" :keep="['status']" />
    <x-filter-tabs param="status" :current="$currentStatus" :tabs="$tabs" label="Saring status desain" />
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="image">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="request('search') ? 'Tidak ada desain yang cocok dengan pencarian.' : $emptyMessage" icon="image">
        @if (request('search'))
          Coba kata kunci lain atau pilih tab Semua.
        @endif
      </x-empty-state>
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar desain</caption>
        <thead>
          <tr>
            <th scope="col">Desain</th>
            <th scope="col">Arsitek</th>
            <th scope="col" class="cell-hide-mobile">Kategori</th>
            <th scope="col" class="cell-hide-mobile">Harga</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $design)
            @php $architect = $design->architectProfile; @endphp
            <tr>
              <td class="cell-primary" data-label="Desain">
                <div class="person">
                  @if ($design->coverUrl())
                    <img src="{{ $design->coverUrl() }}" alt="" width="48" height="48" loading="lazy" style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px; flex: none">
                  @else
                    <x-icon name="image" />
                  @endif
                  <span class="person__name">{{ $design->title }}</span>
                </div>
              </td>
              <td data-label="Arsitek">
                <div class="person">
                  <x-avatar :name="$architect->user->name" :src="$architect->photoPublicUrl()" size="sm" />
                  <span class="person__name">{{ $architect->user->name }}</span>
                </div>
              </td>
              <td data-label="Kategori" class="cell-hide-mobile">{{ $design->category->name }}</td>
              <td data-label="Harga" class="cell-hide-mobile text-muted">{{ $design->priceLabel() }}</td>
              <td data-label="Status"><x-status-badge :status="$design->status" /></td>
              <td class="cell-action">
                <a href="{{ route('catalog.admin.designs.show', $design) }}" class="btn btn-secondary btn-sm">
                  Tinjau<span class="sr-only"> {{ $design->title }}</span>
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
