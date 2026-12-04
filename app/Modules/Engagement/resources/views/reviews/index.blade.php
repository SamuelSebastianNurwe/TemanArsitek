@extends('shared::layouts.public')

@section('title', 'Ulasan untuk '.$architect->user->name)

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('architect.public.show', $architect->id) }}">{{ $architect->user->name }}</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Ulasan</span>
  </nav>

  <div class="page-stack">
    <div>
      <h1 class="page-title">Ulasan untuk {{ $architect->user->name }}</h1>
    </div>

    @if ($summary->count === 0)
      <x-empty-state title="Belum ada ulasan untuk arsitek ini." icon="star" />
    @else
      <section class="card" aria-label="Ringkasan peringkat">
        <x-engagement::rating-summary :summary="$summary" />
      </section>

      <section class="card" aria-label="Daftar ulasan">
        <x-engagement::review-list :reviews="$reviews" />
        <x-pagination :paginator="$reviews" />
      </section>
    @endif
  </div>
@endsection
