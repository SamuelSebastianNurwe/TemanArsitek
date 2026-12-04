@extends('shared::layouts.public')

@section('title', 'Pesanan Saya')

@php
  $tabs = collect($filters)
      ->map(fn ($filter) => ['value' => $filter->value, 'label' => $filter->label(), 'count' => $counts[$filter->value]])
      ->all();
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Pesanan Saya</span>
  </nav>

  <div class="page-stack">
    <div>
      <h1 class="page-title">Pesanan Saya</h1>
      <p class="page-subtitle">Pantau pesanan jasa arsitek dan tindakan yang menunggu Anda.</p>
    </div>

    <x-filter-tabs param="filter" :current="$current" :tabs="$tabs" label="Saring status pesanan" />

    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="flag">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state title="Belum ada pesanan. Pilih arsitek lalu tekan Pesan Jasa Arsitek." icon="flag" />
    @else
      @foreach ($items as $booking)
        <x-booking::booking-row :booking="$booking" />
      @endforeach
    @endif

    <x-pagination :paginator="$items" />
  </div>
@endsection
