@php
  use App\Modules\Booking\Enums\BookingStatus;

  $isArchitectOwner = auth()->user()->can('respond', $booking);
  $isClientOwner = $booking->client_id === auth()->id();
  $isParticipant = $booking->isParticipant(auth()->user());
  $isAdmin = auth()->user()->hasRole(\App\Modules\Shared\Enums\UserRole::Admin);
  $modal = old('modal');
  $reasonMax = config('teman_arsitek.booking.reason_max_length');
@endphp

@error('status')
  <x-alert type="danger"><span>{{ $message }}</span></x-alert>
@enderror

@if ($isArchitectOwner && $booking->status === BookingStatus::Pending)
  <section class="card" aria-labelledby="respond-title">
    <h2 id="respond-title" class="section-title" style="margin-bottom: 14px">Tanggapi Pesanan</h2>
    <form method="POST" action="{{ route('booking.architect.offer', $booking->id) }}" novalidate>
      @csrf
      <div class="form-group">
        <label for="offer_amount">Nominal penawaran (Rp)<span class="form-required" aria-hidden="true">*</span></label>
        <input type="text" id="offer_amount" name="offer_amount" inputmode="numeric" value="{{ old('offer_amount') }}" @class(['is-invalid' => $errors->has('offer_amount')])>
        <p class="text-muted text-small">Acuan paket: {{ $booking->package_price_label }}</p>
        @error('offer_amount')<p class="form-error" role="alert">{{ $message }}</p>@enderror
      </div>
      <div class="form-group">
        <label for="offer_scope">Lingkup pekerjaan<span class="form-required" aria-hidden="true">*</span></label>
        <textarea id="offer_scope" name="offer_scope" rows="4" @class(['is-invalid' => $errors->has('offer_scope')])>{{ old('offer_scope') }}</textarea>
        @error('offer_scope')<p class="form-error" role="alert">{{ $message }}</p>@enderror
      </div>
      <div class="form-group">
        <label for="offer_duration_days">Durasi pengerjaan (hari)<span class="form-required" aria-hidden="true">*</span></label>
        <input type="number" id="offer_duration_days" name="offer_duration_days" min="1" value="{{ old('offer_duration_days') }}" @class(['is-invalid' => $errors->has('offer_duration_days')])>
        @error('offer_duration_days')<p class="form-error" role="alert">{{ $message }}</p>@enderror
      </div>
      <div style="display: flex; flex-wrap: wrap; gap: 8px">
        <button type="submit" class="btn btn-primary">Kirim Penawaran</button>
        <button type="button" class="btn btn-danger-outline" data-modal-open="modal-tolak-pesanan">Tolak</button>
      </div>
    </form>
  </section>

  <x-modal id="modal-tolak-pesanan" title="Tolak pesanan ini?" :open="$errors->has('reason') && $modal === 'reject'">
    <form method="POST" action="{{ route('booking.architect.reject', $booking->id) }}" novalidate>
      @csrf
      <input type="hidden" name="modal" value="reject">
      <p class="text-muted" style="margin: 8px 0 18px">Alasan penolakan akan dikirim ke klien.</p>
      <div class="form-group">
        <label for="reason-reject">Alasan penolakan<span class="form-required" aria-hidden="true">*</span></label>
        <textarea id="reason-reject" name="reason" rows="4" maxlength="{{ $reasonMax }}">{{ $modal === 'reject' ? old('reason') : '' }}</textarea>
        @if ($modal === 'reject') @error('reason')<p class="form-error" role="alert">{{ $message }}</p>@enderror @endif
      </div>
      <div class="modal__actions">
        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-danger">Tolak pesanan</button>
      </div>
    </form>
  </x-modal>
@endif

@if ($isClientOwner && $booking->status === BookingStatus::Offered)
  <section class="card" aria-labelledby="decide-title">
    <h2 id="decide-title" class="section-title" style="margin-bottom: 14px">Keputusan Anda</h2>
    <p class="text-muted">Setujui penawaran untuk lanjut ke pembayaran DP, atau tolak penawaran ini.</p>
    <p style="margin-top: 8px">
      {{ \App\Modules\Payment\Enums\PaymentStage::DownPayment->label() }} yang dibayar setelah persetujuan:
      <strong>{{ \App\Modules\Catalog\Support\Rupiah::format(\App\Modules\Payment\Support\PaymentSplit::downPayment((int) $booking->offer_amount)) }}</strong>
    </p>
    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px">
      <form method="POST" action="{{ route('booking.client.accept-offer', $booking->id) }}" data-confirm="Setujui penawaran {{ $booking->offerLabel() }}?">
        @csrf
        <button type="submit" class="btn btn-primary">Setujui Penawaran</button>
      </form>
      <button type="button" class="btn btn-danger-outline" data-modal-open="modal-tolak-penawaran">Tolak Penawaran</button>
    </div>
  </section>

  <x-modal id="modal-tolak-penawaran" title="Tolak penawaran ini?" :open="$errors->has('reason') && $modal === 'decline'">
    <form method="POST" action="{{ route('booking.client.decline-offer', $booking->id) }}" novalidate>
      @csrf
      <input type="hidden" name="modal" value="decline">
      <p class="text-muted" style="margin: 8px 0 18px">Pesanan akan dibatalkan. Alasan boleh dikosongkan.</p>
      <div class="form-group">
        <label for="reason-decline">Alasan (opsional)</label>
        <textarea id="reason-decline" name="reason" rows="4" maxlength="{{ $reasonMax }}">{{ $modal === 'decline' ? old('reason') : '' }}</textarea>
        @if ($modal === 'decline') @error('reason')<p class="form-error" role="alert">{{ $message }}</p>@enderror @endif
      </div>
      <div class="modal__actions">
        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-danger">Tolak penawaran</button>
      </div>
    </form>
  </x-modal>
@endif

@if ($isArchitectOwner && $booking->status === BookingStatus::InProgress && $booking->revision_note)
  <x-alert type="warning"><span>Klien meminta revisi: {{ $booking->revision_note }}</span></x-alert>
@endif

@if ($isArchitectOwner && $booking->status === BookingStatus::AwaitingSettlement)
  <x-alert type="info"><span>Menunggu pelunasan klien.</span></x-alert>
@endif

@if ($isArchitectOwner && $booking->status === BookingStatus::AwaitingConfirmation)
  <x-alert type="info"><span>Pelunasan sudah diverifikasi dan ditahan admin. Menunggu konfirmasi klien.</span></x-alert>
@endif

@if ($isClientOwner && $booking->status === BookingStatus::AwaitingSettlement)
  <x-alert type="info">
    <span>Arsitek mengajukan pekerjaan selesai. Bayar pelunasan {{ \App\Modules\Catalog\Support\Rupiah::format(\App\Modules\Payment\Support\PaymentSplit::settlement((int) $booking->offer_amount)) }}; dana ditahan admin sampai Anda mengonfirmasi.</span>
  </x-alert>
@endif

@if ($isClientOwner && $booking->status === BookingStatus::AwaitingConfirmation)
  <section class="card" aria-labelledby="confirm-title">
    <h2 id="confirm-title" class="section-title" style="margin-bottom: 14px">Konfirmasi Pekerjaan</h2>
    <p class="text-muted">Periksa hasil pekerjaan arsitek. Dana pelunasan tetap ditahan selama revisi.</p>
    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px">
      <form method="POST" action="{{ route('booking.client.confirm-completion', $booking->id) }}" data-confirm="Konfirmasi pekerjaan selesai? Dana pelunasan akan disalurkan ke arsitek.">
        @csrf
        <button type="submit" class="btn btn-primary">Konfirmasi Pekerjaan Selesai</button>
      </form>
      <button type="button" class="btn btn-danger-outline" data-modal-open="modal-minta-revisi">Minta Revisi</button>
    </div>
  </section>

  <x-modal id="modal-minta-revisi" title="Minta revisi pekerjaan?" :open="$errors->has('reason') && $modal === 'revision'">
    <form method="POST" action="{{ route('booking.client.request-revision', $booking->id) }}" novalidate>
      @csrf
      <input type="hidden" name="modal" value="revision">
      <p class="text-muted" style="margin: 8px 0 18px">Dana pelunasan tetap ditahan selama revisi.</p>
      <div class="form-group">
        <label for="reason-revision">Catatan revisi<span class="form-required" aria-hidden="true">*</span></label>
        <textarea id="reason-revision" name="reason" rows="4" maxlength="{{ $reasonMax }}">{{ $modal === 'revision' ? old('reason') : '' }}</textarea>
        @if ($modal === 'revision') @error('reason')<p class="form-error" role="alert">{{ $message }}</p>@enderror @endif
      </div>
      <div class="modal__actions">
        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-danger">Kirim permintaan revisi</button>
      </div>
    </form>
  </x-modal>
@endif

@if ($booking->status === BookingStatus::Disputed)
  <x-alert type="danger">
    <span>Sengketa dibuka oleh {{ $booking->disputer?->name ?? 'peserta' }} pada {{ $booking->disputed_at->locale('id')->translatedFormat('d F Y') }}: {{ $booking->dispute_reason }}. Progres, pembayaran, dan penyaluran dana ditunda sampai admin memutuskan.</span>
  </x-alert>
@endif

@if ($booking->dispute_outcome)
  <section class="card" aria-labelledby="dispute-result-title">
    <h2 id="dispute-result-title" class="section-title" style="margin-bottom: 14px">Keputusan Sengketa</h2>
    <p>Keputusan admin: {{ $booking->dispute_outcome->label() }} — {{ $booking->dispute_resolution }}</p>
  </section>
@endif

@if ($isParticipant && $booking->status->canBeDisputed())
  <section class="card" aria-labelledby="dispute-title">
    <h2 id="dispute-title" class="section-title" style="margin-bottom: 14px">Ada Masalah?</h2>
    <p class="text-muted">Laporkan masalah ke admin. Progres, pembayaran, dan penyaluran dana ditunda sampai admin memutuskan.</p>
    <button type="button" class="btn btn-danger-outline" style="margin-top: 12px" data-modal-open="modal-laporkan-masalah">Laporkan masalah</button>
  </section>

  <x-modal id="modal-laporkan-masalah" title="Laporkan masalah pesanan ini?" :open="$errors->has('reason') && $modal === 'dispute'">
    <form method="POST" action="{{ route('booking.dispute.store', $booking->id) }}" data-confirm="Laporkan masalah ke admin? Proyek akan ditunda sampai ada keputusan." novalidate>
      @csrf
      <input type="hidden" name="modal" value="dispute">
      <div class="form-group" style="margin-top: 8px">
        <label for="reason-dispute">Alasan laporan<span class="form-required" aria-hidden="true">*</span></label>
        <textarea id="reason-dispute" name="reason" rows="4" maxlength="{{ $reasonMax }}">{{ $modal === 'dispute' ? old('reason') : '' }}</textarea>
        @if ($modal === 'dispute') @error('reason')<p class="form-error" role="alert">{{ $message }}</p>@enderror @endif
      </div>
      <div class="modal__actions">
        <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-danger">Laporkan</button>
      </div>
    </form>
  </x-modal>
@endif

@if ($isAdmin && $booking->status === BookingStatus::Disputed)
  <section class="card" aria-labelledby="resolve-title">
    <h2 id="resolve-title" class="section-title" style="margin-bottom: 14px">Putuskan Sengketa</h2>
    <form method="POST" action="{{ route('booking.admin.resolve-dispute', $booking->id) }}" novalidate>
      @csrf
      <fieldset class="form-group">
        <legend>Keputusan<span class="form-required" aria-hidden="true">*</span></legend>
        @foreach (\App\Modules\Booking\Enums\DisputeOutcome::cases() as $outcome)
          <label style="display: block; font-weight: normal">
            <input type="radio" name="outcome" value="{{ $outcome->value }}" @checked(old('outcome') === $outcome->value)> {{ $outcome->label() }}
          </label>
        @endforeach
        <p class="text-muted text-small">Dana DP yang sudah disalurkan tidak ditarik otomatis; dana yang ditahan atau belum disalurkan dibatalkan; catat pengembalian dana ke klien di catatan keputusan.</p>
        @error('outcome')<p class="form-error" role="alert">{{ $message }}</p>@enderror
      </fieldset>
      <div class="form-group">
        <label for="resolution">Catatan keputusan<span class="form-required" aria-hidden="true">*</span></label>
        <textarea id="resolution" name="resolution" rows="4" maxlength="{{ $reasonMax }}" @class(['is-invalid' => $errors->has('resolution')])>{{ old('resolution') }}</textarea>
        @error('resolution')<p class="form-error" role="alert">{{ $message }}</p>@enderror
      </div>
      <button type="submit" class="btn btn-primary" data-confirm="Simpan keputusan sengketa ini?">Simpan Keputusan</button>
    </form>
  </section>
@endif

@if ($isClientOwner && in_array($booking->status, [BookingStatus::Pending, BookingStatus::AwaitingDownPayment], true))
  <section class="card" aria-labelledby="cancel-title">
    <h2 id="cancel-title" class="section-title" style="margin-bottom: 14px">Batalkan Pesanan</h2>
    <button type="button" class="btn btn-danger-outline" data-modal-open="modal-batalkan-pesanan">Batalkan Pesanan</button>
  </section>

  <x-modal id="modal-batalkan-pesanan" title="Batalkan pesanan ini?" :open="$errors->has('reason') && $modal === 'cancel'">
    <form method="POST" action="{{ route('booking.client.cancel', $booking->id) }}" novalidate>
      @csrf
      <input type="hidden" name="modal" value="cancel">
      <div class="form-group" style="margin-top: 8px">
        <label for="reason-cancel">Alasan pembatalan<span class="form-required" aria-hidden="true">*</span></label>
        <textarea id="reason-cancel" name="reason" rows="4" maxlength="{{ $reasonMax }}">{{ $modal === 'cancel' ? old('reason') : '' }}</textarea>
        @if ($modal === 'cancel') @error('reason')<p class="form-error" role="alert">{{ $message }}</p>@enderror @endif
      </div>
      <div class="modal__actions">
        <button type="button" class="btn btn-secondary" data-modal-close>Kembali</button>
        <button type="submit" class="btn btn-danger">Batalkan pesanan</button>
      </div>
    </form>
  </x-modal>
@endif
