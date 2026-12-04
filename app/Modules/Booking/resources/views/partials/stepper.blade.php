@php
  use App\Modules\Booking\Enums\BookingStatus;

  $steps = [
      ['label' => 'Diajukan', 'at' => $booking->created_at],
      ['label' => 'Penawaran', 'at' => $booking->responded_at],
      ['label' => 'DP', 'at' => $booking->started_at],
      ['label' => 'Dikerjakan', 'at' => $booking->completion_requested_at],
      ['label' => 'Pelunasan', 'at' => $booking->settlement_paid_at],
      ['label' => 'Konfirmasi selesai', 'at' => $booking->completion_confirmed_at],
      ['label' => 'Selesai', 'at' => $booking->completed_at],
  ];
  $positions = [
      BookingStatus::Pending->value => 0,
      BookingStatus::Offered->value => 1,
      BookingStatus::AwaitingDownPayment->value => 2,
      BookingStatus::InProgress->value => 3,
      BookingStatus::AwaitingSettlement->value => 4,
      BookingStatus::AwaitingConfirmation->value => 5,
      BookingStatus::Completed->value => 6,
  ];
  $isDisputed = $booking->status === BookingStatus::Disputed;
  $effective = $isDisputed ? ($booking->status_before_dispute ?? BookingStatus::InProgress) : $booking->status;
  $current = $positions[$effective->value] ?? 0;
@endphp

@if ($booking->status === BookingStatus::Rejected)
  <x-alert type="danger"><span>Pesanan ditolak arsitek. Alasan: {{ $booking->rejection_reason }}</span></x-alert>
@elseif ($booking->status === BookingStatus::Cancelled)
  <x-alert type="warning"><span>Pesanan dibatalkan. Alasan: {{ $booking->cancellation_reason }}</span></x-alert>
@else
  <section class="card" aria-labelledby="stepper-title">
    <h2 id="stepper-title" class="section-title" style="margin-bottom: 14px">Tahapan Pesanan</h2>
    <ol class="steps" aria-label="Tahapan pesanan">
      @foreach ($steps as $index => $step)
        @php
          $state = $index < $current || ($index === $current && $effective === BookingStatus::Completed) ? 'done' : ($index === $current ? 'current' : 'upcoming');
        @endphp
        <li @class(['step', 'is-done' => $state === 'done', 'is-current' => $index === $current]) @if ($index === $current) aria-current="step" @endif>
          <span class="step__marker">{{ $index + 1 }}</span>
          <span>
            <span class="step__title">{{ $step['label'] }}</span>
            <span class="step__desc">
              @if ($index === $current && $isDisputed)
                Sengketa — menunggu keputusan admin
              @elseif ($step['at'] !== null && $state !== 'upcoming')
                {{ $step['at']->locale('id')->translatedFormat('d F Y') }}
              @endif
            </span>
          </span>
        </li>
      @endforeach
    </ol>
  </section>
@endif
