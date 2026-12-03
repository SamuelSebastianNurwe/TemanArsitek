@props(['id', 'title', 'open' => false])

{{-- Dibuka lewat tombol [data-modal-open="{id}"]; otomatis terbuka bila $open (mis. ada error validasi). --}}
<dialog id="{{ $id }}" class="modal" aria-labelledby="{{ $id }}-title" @if ($open) data-open-on-load @endif>
  <div class="modal__body">
    <button type="button" class="modal__close" data-modal-close aria-label="Tutup">
      <x-icon name="x" />
    </button>
    <h2 id="{{ $id }}-title" class="modal__title">{{ $title }}</h2>
    {{ $slot }}
  </div>
</dialog>
