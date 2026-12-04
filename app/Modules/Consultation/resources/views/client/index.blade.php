@extends('shared::layouts.public')

@section('title', 'Konsultasi Saya')

@php
  $tabs = collect($filters)
      ->map(fn ($filter) => ['value' => $filter->value, 'label' => $filter->label(), 'count' => $counts[$filter->value]])
      ->all();
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Konsultasi Saya</span>
  </nav>

  <div class="page-stack">
    <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between">
      <div>
        <h1 class="page-title">Konsultasi Saya</h1>
        <p class="page-subtitle">Pantau pengajuan konsultasi berbayar dan riwayat Tanya Singkat Anda.</p>
      </div>
      <a href="{{ route('consultation.quick.create') }}" class="btn btn-secondary">Tanya Singkat</a>
    </div>

    @error('status')
      <x-alert type="danger"><span>{{ $message }}</span></x-alert>
    @enderror

    <x-filter-tabs param="status" :current="$current" :tabs="$tabs" label="Saring status konsultasi" />

    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="chat">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state title="Belum ada konsultasi. Mulai dari profil arsitek atau Tanya Singkat." icon="chat" />
    @else
      @foreach ($items as $consultation)
        <x-consultation::consultation-row :consultation="$consultation" />
      @endforeach
    @endif

    <x-pagination :paginator="$items" />
  </div>
@endsection
