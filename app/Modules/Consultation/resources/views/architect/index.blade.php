@extends('shared::layouts.architect')

@section('title', 'Permintaan Konsultasi')

@php
  $tabs = collect($filters)
      ->map(fn ($filter) => ['value' => $filter->value, 'label' => $filter->label(), 'count' => $counts[$filter->value]])
      ->all();
@endphp

@section('content')
  <div class="page-stack">
    <div>
      <h1 class="page-title">Permintaan Konsultasi</h1>
      <p class="page-subtitle">Tanggapi pengajuan klien. Percakapan dibuka setelah DP klien diverifikasi.</p>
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
      <x-empty-state title="Belum ada permintaan konsultasi di tab ini." icon="chat" />
    @else
      @foreach ($items as $consultation)
        @php $isRequested = $consultation->status === \App\Modules\Consultation\Enums\ConsultationStatus::Requested; @endphp
        <article class="card">
          <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
            <x-status-badge :status="$consultation->status" />
            @if (($consultation->unread_count ?? 0) > 0)
              <span class="badge badge--warning">{{ $consultation->unread_count }} baru</span>
            @endif
          </div>

          <p class="public-card__title">{{ $consultation->topic }}</p>
          <p class="text-muted text-small">
            {{ $consultation->client->name }} · {{ $consultation->package_name }} · {{ $consultation->priceLabel() }}
          </p>
          <p class="text-muted text-small">{{ \App\Modules\Consultation\Support\LocalTime::dateTime($consultation->last_message_at ?? $consultation->created_at, 'j M Y H:i') }}</p>

          @if ($isRequested && $consultation->firstMessage)
            <p style="margin-top: 8px">{{ \Illuminate\Support\Str::limit($consultation->firstMessage->body, 160) }}</p>
          @endif

          <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px">
            @if (Route::has('consultation.show'))
              <a href="{{ route('consultation.show', $consultation->id) }}" class="btn btn-secondary btn-sm">Buka</a>
            @endif
            @if ($isRequested)
              <form method="POST" action="{{ route('consultation.architect.accept', $consultation->id) }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm">Terima</button>
              </form>
              <button type="button" class="btn btn-danger-outline btn-sm" data-modal-open="modal-tolak-{{ $consultation->id }}">Tolak</button>
            @endif
          </div>
        </article>

        @if ($isRequested)
          <x-modal :id="'modal-tolak-'.$consultation->id" :title="'Tolak pengajuan '.$consultation->topic.'?'" :open="$errors->has('reason') && (int) old('consultation_id') === $consultation->id">

            <form method="POST" action="{{ route('consultation.architect.reject', $consultation->id) }}" novalidate>
              @csrf
              <input type="hidden" name="consultation_id" value="{{ $consultation->id }}">
              <p class="text-muted" style="margin: 8px 0 18px">Alasan penolakan akan dikirim ke klien.</p>
              @php $hasError = $errors->has('reason') && (int) old('consultation_id') === $consultation->id; @endphp
              <div class="form-group">
                <label for="reason-{{ $consultation->id }}">Alasan penolakan<span class="form-required" aria-hidden="true">*</span></label>
                <textarea
                  id="reason-{{ $consultation->id }}"
                  name="reason"
                  rows="4"
                  maxlength="{{ config('teman_arsitek.consultation.reason_max_length') }}"
                  placeholder="Mis. jadwal saya penuh bulan ini."
                  @class(['is-invalid' => $hasError])
                  @if ($hasError) aria-invalid="true" @endif
                >{{ $hasError ? old('reason') : '' }}</textarea>
                @if ($hasError)
                  <p class="form-error" role="alert">{{ $errors->first('reason') }}</p>
                @endif
              </div>
              <div class="modal__actions">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger">Tolak pengajuan</button>
              </div>
            </form>
          </x-modal>
        @endif
      @endforeach
    @endif

    <x-pagination :paginator="$items" />
  </div>
@endsection
