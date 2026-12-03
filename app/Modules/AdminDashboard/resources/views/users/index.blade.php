@extends('shared::layouts.admin')

@section('title', 'Kelola Pengguna')
@section('page_title', 'Kelola Pengguna')
@section('page_subtitle', 'Akun nonaktif tidak bisa masuk ke sistem')

@php
  use App\Modules\Shared\Enums\UserRole;
  use App\Modules\Auth\Enums\UserStatus;

  $tabs = collect(UserRole::cases())
      ->map(fn ($role) => ['value' => $role->value, 'label' => $role->label(), 'count' => $counts[$role->value]])
      ->prepend(['value' => null, 'label' => 'Semua', 'count' => $counts['all']])
      ->all();
  $currentUser = auth()->user();
@endphp

@section('content')
  <div class="toolbar">
    <x-search-box placeholder="Cari nama atau email…" :keep="['role', 'status']" />
    <x-filter-tabs param="role" :current="$currentRole" :tabs="$tabs" label="Saring peran" />
  </div>

  <div class="data-table-wrap">
    @if ($users->isEmpty() && $users->total() > 0)
      <x-empty-state title="Halaman ini kosong.">
        <a href="{{ $users->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($users->isEmpty())
      <x-empty-state :title="request('search') ? 'Tidak ada pengguna yang cocok dengan pencarian.' : 'Belum ada pengguna di kategori ini.'" icon="users" />
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar pengguna</caption>
        <thead>
          <tr>
            <th scope="col">Pengguna</th>
            <th scope="col">Peran</th>
            <th scope="col" class="cell-hide-mobile">Bergabung</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($users as $user)
            <tr>
              <td class="cell-primary" data-label="Pengguna">
                <div class="person">
                  <x-avatar :name="$user->name" size="sm" />
                  <div>
                    <span class="person__name">{{ $user->name }}</span>
                    <span class="person__email">{{ $user->email }}</span>
                  </div>
                </div>
              </td>
              <td data-label="Peran"><span class="chip">{{ $user->role->label() }}</span></td>
              <td data-label="Bergabung" class="cell-hide-mobile text-muted">{{ $user->created_at?->translatedFormat('M Y') ?? '—' }}</td>
              <td data-label="Status"><x-status-badge :status="$user->status" /></td>
              <td class="cell-action">
                @if ($user->is($currentUser))
                  <span class="text-muted text-small">Akun kamu</span>
                @elseif ($user->hasRole(UserRole::Admin))
                  <span class="sr-only">Akun admin tidak bisa diubah statusnya</span>
                @elseif ($user->status === UserStatus::Active)
                  <form method="POST" action="{{ route('admin.users.status', $user) }}" data-confirm="Nonaktifkan akun {{ $user->name }}? Pengguna ini tidak akan bisa masuk.">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ UserStatus::Inactive->value }}">
                    <button type="submit" class="btn btn-danger-outline btn-sm">Nonaktifkan<span class="sr-only"> {{ $user->name }}</span></button>
                  </form>
                @else
                  <form method="POST" action="{{ route('admin.users.status', $user) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ UserStatus::Active->value }}">
                    <button type="submit" class="btn btn-secondary btn-sm">Aktifkan<span class="sr-only"> {{ $user->name }}</span></button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$users" />
@endsection
