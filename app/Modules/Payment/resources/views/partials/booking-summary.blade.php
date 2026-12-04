@php
  use App\Modules\Catalog\Support\Rupiah;
  use App\Modules\Payment\Enums\PayoutStatus;
  use App\Modules\Payment\Enums\PaymentStage;
@endphp

@if ($paymentSummary !== null)
  <section class="card" aria-labelledby="payment-summary-title">
    <h2 id="payment-summary-title" class="section-title" style="margin-bottom: 14px">Pembayaran</h2>

    @if ($paymentSummary['locked'])
      <p class="text-muted">Pembayaran tersedia setelah penawaran disetujui.</p>
    @else
      <dl class="info-grid">
        <div><dt>Total kesepakatan</dt><dd>{{ Rupiah::format($paymentSummary['total']) }}</dd></div>
      </dl>

      <ul class="page-stack" style="margin-top: 14px">
        @foreach ($paymentSummary['rows'] as $row)
          <li>
            <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center">
              <strong>{{ $row['stage']->label() }}</strong>
              <span>{{ Rupiah::format($row['amount']) }}</span>
              <span class="badge badge--{{ $row['variant'] }}">{{ $row['status'] }}</span>
              @if ($row['canPay'])
                <a href="{{ route('payment.bookings.create', $booking->id) }}" class="btn btn-primary btn-sm">
                  {{ $row['stage'] === PaymentStage::DownPayment ? 'Bayar DP' : 'Bayar pelunasan' }}
                </a>
              @endif
            </div>
            @if ($row['reason'])
              <p class="text-small">Alasan penolakan: {{ $row['reason'] }}</p>
            @endif
            @foreach ($row['proofs'] as $payment)
              @can('viewProof', $payment)
                <p class="text-small">
                  <a href="{{ route('payment.proofs.show', $payment->id) }}" target="_blank" rel="noopener">Lihat bukti {{ $payment->created_at->locale('id')->translatedFormat('d F Y') }}</a>
                </p>
              @endcan
            @endforeach
            @foreach ($row['payouts'] as $payment)
              <p class="text-small text-muted">
                Penyaluran dana:
                {{ $payment->payout->status === PayoutStatus::Held ? 'Ditahan admin sampai klien mengonfirmasi selesai' : $payment->payout->status->label() }}
              </p>
            @endforeach
          </li>
        @endforeach
      </ul>

      @if ($paymentSummary['settlementNote'])
        <p class="text-muted text-small" style="margin-top: 12px">Dana pelunasan ditahan admin sampai Anda mengonfirmasi pekerjaan selesai.</p>
      @endif
    @endif
  </section>
@endif
