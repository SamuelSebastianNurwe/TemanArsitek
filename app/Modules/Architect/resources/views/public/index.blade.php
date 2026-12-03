@extends('shared::layouts.public')

@section('title', 'Arsitek Terverifikasi')

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">Arsitek Terverifikasi</h1>
      <p class="page-subtitle">Semua arsitek di bawah ini sudah diperiksa oleh tim Teman Arsitek. Pilih salah satu untuk melihat profil dan karyanya.</p>
    </div>
    <p class="text-muted">{{ $profiles->total() }} arsitek</p>
  </div>

  <div class="page-stack">
    @if ($profiles->isEmpty() && $profiles->total() > 0)
      <x-empty-state title="Halaman ini kosong.">
        <a href="{{ request()->fullUrlWithQuery(['page' => 1]) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($profiles->isEmpty())
      <x-empty-state title="Belum ada arsitek terverifikasi." icon="users" />
    @else
      <div class="public-grid">
        @foreach ($profiles as $p)
          <x-architect::architect-card :profile="$p" />
        @endforeach
      </div>

      <x-pagination :paginator="$profiles" />
    @endif
  </div>
@endsection
