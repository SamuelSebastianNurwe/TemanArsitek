@extends('shared::layouts.public')

@section('title', 'Tanya Singkat')

@php
  $exhausted = $quota->isExhausted();
  $selectedTopic = old('topic');
@endphp

@section('content')
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('home') }}">Beranda</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Tanya Singkat</span>
  </nav>

  <div class="page-stack">
    <div>
      <h1 class="page-title">Tanya Singkat</h1>
      <p class="page-subtitle">Pilih topik, tulis pertanyaan, dan dapatkan jawaban umum seketika.</p>
    </div>

    @if ($architect)
      <section class="card" aria-label="Arsitek tujuan">
        <div class="public-card__person">
          <x-avatar :name="$architect->user->name" :src="$architect->photoPublicUrl()" size="sm" />
          <div>
            <p class="public-card__title">{{ $architect->user->name }}</p>
            <p class="text-muted text-small">{{ $architect->location?->label() ?? $architect->city }}</p>
          </div>
        </div>
      </section>
    @endif

    <x-alert type="info">
      <x-icon name="alert" />
      <span>Pertanyaan dijawab otomatis oleh sistem dari kumpulan jawaban umum, bukan oleh arsitek.</span>
    </x-alert>

    <p class="text-muted">Sisa kuota: {{ $quota->remaining }} dari {{ $quota->limit }} pertanyaan (30 hari terakhir).</p>

    @if ($exhausted)
      <x-alert type="warning">
        <x-icon name="alert" />
        <span>Kuota Tanya Singkat Anda habis. {{ $quota->renewsAt ? 'Kuota pulih pada '.\App\Modules\Consultation\Support\LocalTime::dateTime($quota->renewsAt, 'd F Y H:i').'.' : 'Kuota belum tersedia.' }} Untuk jawaban langsung, ajukan konsultasi berbayar.</span>
      </x-alert>
    @endif

    <form method="POST" action="{{ route('consultation.quick.store') }}" novalidate>
      @csrf
      @if ($architect)
        <input type="hidden" name="architect_id" value="{{ $architect->id }}">
      @endif

      <section class="card" aria-labelledby="quick-title">
        <h2 id="quick-title" class="section-title" style="margin-bottom: 20px">Pertanyaan Anda</h2>

        <fieldset class="fieldset-reset" @disabled($exhausted)>
          <legend class="form-label">Topik<span class="form-required" aria-hidden="true">*</span></legend>
          @foreach ($topics as $topic)
            <label class="radio-row">
              <input type="radio" name="topic" value="{{ $topic->value }}" @checked($selectedTopic === $topic->value)>
              {{ $topic->label() }}
            </label>
          @endforeach
          <x-form.error name="topic" />

          <div style="margin-top: 16px">
            <x-form.textarea name="question" label="Pertanyaan" required rows="5" maxlength="{{ config('teman_arsitek.consultation.message_max_length') }}" placeholder="Tulis pertanyaan Anda" />
          </div>
          <x-form.error name="architect_id" />

          <div class="form-actions" style="margin-top: 24px">
            <button type="submit" class="btn btn-primary" @disabled($exhausted)>Kirim Pertanyaan</button>
          </div>
        </fieldset>
      </section>
    </form>
  </div>
@endsection
