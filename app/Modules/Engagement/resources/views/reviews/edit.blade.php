@extends('shared::layouts.public')

@section('title', 'Ulasan untuk '.$architect->user->name)

@php
  $selectedRating = (string) old('rating', $review?->rating);
  $isHidden = $review?->status === \App\Modules\Engagement\Enums\ReviewStatus::Hidden;
@endphp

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
      <p class="page-subtitle">Bagikan pengalaman Anda berkonsultasi dengan arsitek ini. Anda bisa mengubah ulasan kapan saja.</p>
    </div>

    @if ($isHidden)
      <x-alert type="warning">
        <x-icon name="info" />
        <span>Ulasan Anda disembunyikan admin: {{ rtrim($review->hidden_reason, '.') }}. Perubahan tetap disimpan, tetapi ulasan tidak tampil.</span>
      </x-alert>
    @endif

    <form method="POST" action="{{ route('engagement.reviews.save', $architect->id) }}" novalidate>
      @csrf
      @method('PUT')

      <section class="card" aria-labelledby="review-title">
        <h2 id="review-title" class="section-title" style="margin-bottom: 20px">Ulasan Anda</h2>

        <fieldset class="fieldset-reset">
          <legend class="form-label">Peringkat<span class="form-required" aria-hidden="true">*</span></legend>
          @foreach (range(1, 5) as $star)
            <label class="radio-row">
              <input type="radio" name="rating" value="{{ $star }}" @checked($selectedRating === (string) $star)>
              {{ $star }} bintang
            </label>
          @endforeach
          <x-form.error name="rating" />
        </fieldset>

        <div style="margin-top: 16px">
          <x-form.textarea name="comment" label="Komentar" required rows="6" :value="$review?->comment" maxlength="{{ config('teman_arsitek.engagement.review_max_length') }}" placeholder="Ceritakan pengalaman Anda" />
        </div>

        <div class="form-actions" style="margin-top: 24px">
          <button type="submit" class="btn btn-primary">Simpan Ulasan</button>
          <a href="{{ route('architect.public.show', $architect->id) }}" class="btn btn-secondary">Batal</a>
        </div>
      </section>
    </form>
  </div>
@endsection
