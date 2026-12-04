{{-- Form tolak bukti dengan alasan; dipakai di modal dan sebagai cadangan tanpa JavaScript. --}}
<form method="POST" action="{{ route('payment.admin.payments.reject', $payment->id) }}" novalidate>
  @csrf
  <p class="text-muted" style="margin: 8px 0 18px">Alasan akan ditampilkan ke klien supaya ia dapat mengunggah bukti yang benar.</p>
  <x-form.textarea
    :name="'reason'"
    label="Alasan penolakan"
    required
    rows="4"
    maxlength="{{ config('teman_arsitek.payment.reason_max_length') }}"
    placeholder="mis. Nominal pada bukti tidak sesuai tagihan."
  />
  <div class="modal__actions">
    @if ($inModal)
      <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
    @endif
    <button type="submit" class="btn btn-danger">Tolak Bukti</button>
  </div>
</form>
