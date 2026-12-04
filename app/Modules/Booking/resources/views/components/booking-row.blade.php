@props(['booking'])

<article class="card">
  <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
    <span class="badge badge--neutral">{{ $booking->code() }}</span>
    <x-status-badge :status="$booking->status" />
    @if ($booking->status->needsClientAction())
      <span class="badge badge--warning">Perlu tindakan Anda</span>
    @endif
  </div>

  <p class="public-card__title">
    {{ $booking->package_name }}@if ($booking->design_title) · {{ $booking->design_title }}@endif
  </p>
  <p class="text-muted text-small">
    {{ $booking->architectProfile->user->name }}
    @if ($booking->offer_amount !== null)
      · Penawaran {{ $booking->offerLabel() }}
    @endif
  </p>
  <p class="text-muted text-small">Diperbarui {{ $booking->updated_at->locale('id')->translatedFormat('d F Y H:i') }}</p>

  <div style="margin-top: 12px">
    <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-secondary btn-sm">Buka</a>
  </div>
</article>
