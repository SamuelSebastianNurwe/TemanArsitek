@props(['consultation'])

@php
  $isQuick = $consultation->type === \App\Modules\Consultation\Enums\ConsultationType::Quick;
  $counterpart = $consultation->architectProfile?->user->name ?? 'Sistem';
  $lastAt = $consultation->last_message_at ?? $consultation->created_at;
@endphp

<article class="card">
  <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
    <span class="badge badge--neutral">{{ $consultation->type->label() }}</span>
    <x-status-badge :status="$consultation->status" />
    @if (($consultation->unread_count ?? 0) > 0)
      <span class="badge badge--warning">{{ $consultation->unread_count }} baru</span>
    @endif
  </div>

  <p class="public-card__title">{{ $consultation->topic }}</p>
  <p class="text-muted text-small">
    {{ $counterpart }}
    @unless ($isQuick)
      · {{ $consultation->package_name }} · {{ $consultation->priceLabel() }}
    @endunless
  </p>
  <p class="text-muted text-small">{{ \App\Modules\Consultation\Support\LocalTime::dateTime($lastAt, 'j M Y H:i') }}</p>

  <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px">
    @if (Route::has('consultation.show'))
      <a href="{{ route('consultation.show', $consultation->id) }}" class="btn btn-secondary btn-sm">Buka</a>
    @endif
    @if ($consultation->canBeCancelled())
      <form method="POST" action="{{ route('consultation.client.cancel', $consultation->id) }}" data-confirm="Batalkan pengajuan konsultasi ini?">
        @csrf
        <button type="submit" class="btn btn-danger-outline btn-sm">Batalkan</button>
      </form>
    @endif
  </div>
</article>
