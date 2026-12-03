@extends('shared::layouts.admin')

@section('title', 'Kelola Arsitek')
@section('page_title', 'Kelola Arsitek')
@section('page_subtitle', 'Verifikasi dan pantau data arsitek')

@php
  use App\Modules\Architect\Enums\VerificationStatus;
  use App\Modules\AdminDashboard\Http\Requests\ArchitectIndexRequest;

  $tabs = collect([VerificationStatus::Pending, VerificationStatus::Verified, VerificationStatus::Rejected, VerificationStatus::Draft])
      ->map(fn ($status) => ['value' => $status->value, 'label' => $status->shortLabel(), 'count' => $counts[$status->value]])
      ->push(['value' => ArchitectIndexRequest::ALL_STATUSES, 'label' => 'Semua', 'count' => $counts['all']])
      ->all();

  $emptyMessage = match ($currentStatus) {
      VerificationStatus::Pending->value => 'Tidak ada arsitek yang menunggu verifikasi.',
      VerificationStatus::Verified->value => 'Belum ada arsitek yang terverifikasi.',
      VerificationStatus::Rejected->value => 'Tidak ada arsitek yang ditolak.',
      VerificationStatus::Draft->value => 'Tidak ada arsitek berstatus draf.',
      default => 'Belum ada arsitek terdaftar.',
  };
@endphp

@section('content')
  <div class="toolbar">
    <x-search-box placeholder="Cari nama, email, atau kota arsitek…" :keep="['status']" />
    <x-filter-tabs param="status" :current="$currentStatus" :tabs="$tabs" label="Saring status verifikasi" />
  </div>

  <div class="data-table-wrap">
    @if ($profiles->isEmpty() && $profiles->total() > 0)
      <x-empty-state title="Halaman ini kosong.">
        <a href="{{ $profiles->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($profiles->isEmpty())
      <x-empty-state :title="request('search') ? 'Tidak ada arsitek yang cocok dengan pencarian.' : $emptyMessage" icon="shield">
        @if (request('search'))
          Coba kata kunci lain atau pilih tab Semua.
        @endif
      </x-empty-state>
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar arsitek</caption>
        <thead>
          <tr>
            <th scope="col">Arsitek</th>
            <th scope="col">Kota</th>
            <th scope="col" class="cell-hide-mobile">Pengalaman</th>
            <th scope="col">Diajukan</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($profiles as $profile)
            <tr>
              <td class="cell-primary" data-label="Arsitek">
                <div class="person">
                  <x-avatar :name="$profile->user->name" :src="$profile->photoPublicUrl()" size="sm" />
                  <div>
                    <span class="person__name">{{ $profile->user->name }}</span>
                    <span class="person__email">{{ $profile->user->email }}</span>
                  </div>
                </div>
              </td>
              <td data-label="Kota">{{ $profile->city ?? '—' }}</td>
              <td data-label="Pengalaman" class="cell-hide-mobile">{{ $profile->experience_years !== null ? $profile->experience_years.' tahun' : '—' }}</td>
              <td data-label="Diajukan" class="text-muted">{{ $profile->submitted_at?->translatedFormat('j M Y') ?? '—' }}</td>
              <td data-label="Status"><x-status-badge :status="$profile->verification_status" /></td>
              <td class="cell-action">
                <a href="{{ route('admin.architects.show', $profile) }}" @class(['btn btn-sm', 'btn-primary' => $profile->verification_status === VerificationStatus::Pending, 'btn-secondary' => $profile->verification_status !== VerificationStatus::Pending])>
                  Tinjau<span class="sr-only"> {{ $profile->user->name }}</span>
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$profiles" />
@endsection
