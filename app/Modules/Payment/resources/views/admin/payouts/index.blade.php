@extends('shared::layouts.admin')

@section('title', 'Penyaluran Dana')
@section('page_title', 'Penyaluran Dana')
@section('page_subtitle', 'Catat transfer dana DP dan pelunasan ke rekening arsitek.')

@php
  use App\Modules\Booking\Enums\BookingStatus;
  use App\Modules\Catalog\Support\Rupiah;
  use App\Modules\Payment\Enums\PayoutStatus;

  $tabs = collect($statuses)
      ->map(fn ($status) => ['value' => $status->value, 'label' => $status->label(), 'count' => $counts[$status->value]])
      ->all();
@endphp

@section('content')
  @error('status')
    <x-alert type="error" class="page-flash"><x-icon name="alert" /><span>{{ $message }}</span></x-alert>
  @enderror

  <section class="card" aria-label="Ringkasan dana">
    <dl class="info-grid">
      <div><dt>Siap disalurkan</dt><dd>{{ Rupiah::format($totals['pending']) }}</dd></div>
      <div><dt>Ditahan</dt><dd>{{ Rupiah::format($totals['held']) }}</dd></div>
      <div><dt>Sudah disalurkan</dt><dd>{{ Rupiah::format($totals['released']) }}</dd></div>
    </dl>
  </section>

  <div class="toolbar">
    <x-search-box placeholder="Cari nama arsitek…" :keep="['status']" />
    <x-filter-tabs param="status" :current="$current" :tabs="$tabs" label="Saring status penyaluran" />
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="wallet">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="request()->filled('search') ? 'Tidak ada penyaluran yang cocok.' : 'Belum ada penyaluran di tab ini.'" icon="wallet" />
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar penyaluran dana</caption>
        <thead>
          <tr>
            <th scope="col">Arsitek</th>
            <th scope="col">Pesanan</th>
            <th scope="col">Tahap</th>
            <th scope="col">Nominal</th>
            <th scope="col" class="cell-hide-mobile">Diverifikasi</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $payout)
            @php
              $payment = $payout->payment;
              $disputed = $payment->booking?->status === BookingStatus::Disputed;
              $architectName = $payout->architectProfile->user->name;
              $amountLabel = Rupiah::format($payout->amount);
            @endphp
            <tr>
              <td class="cell-primary" data-label="Arsitek"><span class="person__name">{{ $architectName }}</span></td>
              <td data-label="Pesanan">{{ $payment->reference() }}</td>
              <td data-label="Tahap">{{ $payment->stage->label() }}</td>
              <td data-label="Nominal">{{ $amountLabel }}</td>
              <td data-label="Diverifikasi" class="cell-hide-mobile text-muted">{{ $payment->reviewed_at?->locale('id')->translatedFormat('j M Y') }}</td>
              <td data-label="Status">
                <x-status-badge :status="$payout->status" />
                @if ($disputed && $payout->status === PayoutStatus::Pending)
                  <span class="badge badge--danger">Sengketa</span>
                @endif
              </td>
              <td class="cell-action">
                @if ($payout->status === PayoutStatus::Pending)
                  <button type="button" class="btn btn-primary btn-sm" data-modal-open="modal-salurkan-{{ $payout->id }}" @disabled($disputed)>Catat penyaluran</button>
                @elseif ($payout->status === PayoutStatus::Held)
                  <span class="text-muted text-small">Menunggu konfirmasi klien</span>
                @elseif ($payout->status === PayoutStatus::Released)
                  <span class="text-muted text-small">{{ $payout->transfer_reference }}</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$items" />

  @foreach ($items as $payout)
    @if ($payout->status === PayoutStatus::Pending && $payout->payment->booking?->status !== BookingStatus::Disputed)
      @php $modalId = 'modal-salurkan-'.$payout->id; @endphp
      <x-modal :id="$modalId" :title="'Catat penyaluran '.Rupiah::format($payout->amount).' ke '.$payout->architectProfile->user->name" :open="(int) old('open_modal') === $payout->id && $errors->any()">
        <form method="POST" action="{{ route('payment.admin.payouts.release', $payout->id) }}" novalidate>
          @csrf
          <input type="hidden" name="open_modal" value="{{ $payout->id }}">
          <p class="text-muted" style="margin: 8px 0 18px">Catat setelah Anda mentransfer dana ke rekening arsitek.</p>
          <div class="form-group">
            <label for="transfer-reference-{{ $payout->id }}">Nomor referensi transfer<span class="form-required" aria-hidden="true">*</span></label>
            <input id="transfer-reference-{{ $payout->id }}" name="transfer_reference" type="text" maxlength="{{ config('teman_arsitek.payment.transfer_reference_max_length') }}" value="{{ (int) old('open_modal') === $payout->id ? old('transfer_reference') : '' }}" @class(['is-invalid' => (int) old('open_modal') === $payout->id && $errors->has('transfer_reference')])>
            @if ((int) old('open_modal') === $payout->id)
              <x-form.error name="transfer_reference" />
            @endif
          </div>
          <div class="form-group">
            <label for="note-{{ $payout->id }}">Catatan (opsional)</label>
            <textarea id="note-{{ $payout->id }}" name="note" rows="3" maxlength="{{ config('teman_arsitek.payment.reason_max_length') }}">{{ (int) old('open_modal') === $payout->id ? old('note') : '' }}</textarea>
          </div>
          <div class="modal__actions">
            <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
            <button type="submit" class="btn btn-primary">Catat penyaluran</button>
          </div>
        </form>
      </x-modal>
    @endif
  @endforeach
@endsection
