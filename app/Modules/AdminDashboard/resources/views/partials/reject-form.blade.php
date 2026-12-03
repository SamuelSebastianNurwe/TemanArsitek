{{-- Form tolak dengan alasan; dipakai di modal dan sebagai cadangan tanpa JavaScript. --}}
<form method="POST" action="{{ $action }}" novalidate>
  @csrf
  <p class="text-muted" style="margin: 8px 0 18px">{{ $intro }}</p>
  <x-form.textarea
    :name="'reason'"
    label="Alasan penolakan"
    required
    rows="4"
    maxlength="1000"
    :placeholder="$placeholder"
  />
  <div class="modal__actions">
    @if ($inModal)
      <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
    @endif
    <button type="submit" class="btn btn-danger">{{ $submitLabel }}</button>
  </div>
</form>
