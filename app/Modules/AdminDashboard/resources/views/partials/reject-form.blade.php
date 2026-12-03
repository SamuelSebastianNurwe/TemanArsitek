{{-- Form tolak verifikasi; dipakai di modal dan sebagai cadangan tanpa JavaScript. --}}
<form method="POST" action="{{ route('admin.architects.reject', $profile) }}" novalidate>
  @csrf
  <p class="text-muted" style="margin: 8px 0 18px">
    Alasan akan dikirim ke arsitek supaya ia bisa memperbaiki data lalu mengajukan ulang.
  </p>
  <x-form.textarea
    :name="'reason'"
    label="Alasan penolakan"
    required
    rows="4"
    maxlength="1000"
    placeholder="mis. Foto profil belum ada dan pengalaman belum dijelaskan."
  />
  <div class="modal__actions">
    @if ($inModal)
      <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
    @endif
    <button type="submit" class="btn btn-danger">Tolak Verifikasi</button>
  </div>
</form>
