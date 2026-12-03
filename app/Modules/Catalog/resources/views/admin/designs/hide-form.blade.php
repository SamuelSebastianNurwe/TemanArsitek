{{-- Form sembunyikan dengan alasan; dipakai di modal dan sebagai cadangan tanpa JavaScript. --}}
<form method="POST" action="{{ $action }}" novalidate>
  @csrf
  <p class="text-muted" style="margin: 8px 0 18px">Desain tidak lagi tampil ke publik. Alasan ini terlihat oleh arsitek pemiliknya.</p>
  <x-form.textarea
    :name="'reason'"
    label="Alasan disembunyikan"
    required
    rows="4"
    maxlength="1000"
    placeholder="mis. Foto memuat watermark situs lain."
  />
  <div class="modal__actions">
    @if ($inModal)
      <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
    @endif
    <button type="submit" class="btn btn-danger">Sembunyikan Desain</button>
  </div>
</form>
