@extends($layout)

@section('title', $consultation->topic)

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/consultation-chat.css') }}">
@endpush

@push('scripts')
  <script src="{{ asset('js/consultation-chat.js') }}" defer></script>
@endpush

@php
  use App\Modules\Consultation\Enums\ConsultationStatus;
  use App\Modules\Consultation\Enums\ConsultationType;
  use App\Modules\Consultation\Support\ChatTimeline;

  $viewer = auth()->user();
  $status = $consultation->status;
  $isQuick = $consultation->type === ConsultationType::Quick;
  $architectUser = $consultation->architectProfile?->user;
  $counterpart = $isClient ? ($architectUser?->name ?? 'Sistem Teman Arsitek') : $consultation->client->name;
  $counterpartPhoto = $isClient ? $consultation->architectProfile?->photoPublicUrl() : null;
  $counterpartRole = $isClient ? ($architectUser ? 'Arsitek' : 'Sistem') : 'Klien';
  $lastId = $messages->last()?->id ?? 0;
  $receiptId = $messages->filter(fn ($message) => $message->isFrom($viewer))->last()?->id;
  $seen = $receiptId !== null && $consultation->counterpartReadMessageId($viewer) >= $receiptId;
  $timeline = ChatTimeline::build($messages);
  $reviewRouteExists = Route::has('engagement.reviews.edit');
  $payRouteExists = Route::has('payment.consultations.create');
  $imageMaxMb = (int) config('teman_arsitek.consultation.attachment_image_max_kb') / 1024;
  $videoMaxMb = (int) config('teman_arsitek.consultation.attachment_video_max_kb') / 1024;
  $documentMaxMb = (int) config('teman_arsitek.consultation.attachment_document_max_kb') / 1024;
@endphp

@section('content')
  <div class="page-stack chat-page">
    @if ($isClient)
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('consultation.client.index') }}">Konsultasi Saya</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Percakapan</span>
      </nav>
    @else
      <a href="{{ route('consultation.architect.index') }}" class="text-small">&larr; Kembali ke Permintaan Konsultasi</a>
    @endif

    @error('body')
      <x-alert type="danger"><span>{{ $message }}</span></x-alert>
    @enderror
    @error('attachment')
      <x-alert type="danger"><span>{{ $message }}</span></x-alert>
    @enderror
    @error('status')
      <x-alert type="danger"><span>{{ $message }}</span></x-alert>
    @enderror

    <section class="ta-chat" aria-label="Percakapan dengan {{ $counterpart }}">
      <header class="ta-chat__header">
        <div class="ta-chat__who">
          @if ($isClient && ! $architectUser)
            <span class="ta-chat__system-avatar" aria-hidden="true"><x-icon name="home" /></span>
          @else
            <span class="ta-chat__avatar-wrap">
              <x-avatar :name="$counterpart" :src="$counterpartPhoto" />
              @if ($status === ConsultationStatus::Active)
                <span class="ta-chat__presence" title="Percakapan berlangsung"></span>
              @endif
            </span>
          @endif
          <div class="ta-chat__who-text">
            <p class="ta-chat__name">
              @if ($isClient && $architectUser && $consultation->architect_id && ! $isQuick)
                Dengan <a href="{{ route('architect.public.show', $consultation->architect_id) }}">{{ $counterpart }}</a>
              @elseif ($isClient && $architectUser && $consultation->architect_id)
                Ditujukan ke <a href="{{ route('architect.public.show', $consultation->architect_id) }}">{{ $counterpart }}</a>
              @else
                Dengan {{ $counterpart }}
              @endif
              <span class="ta-chat__role">{{ $counterpartRole }}</span>
            </p>
            <h1 class="ta-chat__topic">{{ $consultation->topic }}</h1>
            <p class="ta-chat__meta">
              <span class="badge badge--neutral">{{ $consultation->type->label() }}</span>
              <x-status-badge :status="$status" />
              @unless ($isQuick)
                <span>{{ $consultation->package_name }} · {{ $consultation->priceLabel() }}</span>
              @endunless
            </p>
          </div>
        </div>

        <div class="ta-chat__actions">
          @if ($isClient && $status === ConsultationStatus::Active)
            <form method="POST" action="{{ route('consultation.client.complete', $consultation->id) }}" data-confirm="Tandai konsultasi selesai? Percakapan akan ditutup.">
              @csrf
              <button type="submit" class="btn btn-secondary btn-sm">Selesaikan konsultasi</button>
            </form>
          @endif
          @if ($isClient && ($paymentBill ?? null) && $payRouteExists)
            <a href="{{ route('payment.consultations.create', $consultation->id) }}" class="btn btn-primary btn-sm">
              {{ $status === ConsultationStatus::AwaitingPayment ? 'Bayar DP' : 'Bayar pelunasan' }}
            </a>
          @endif
          @if ($isClient && $status === ConsultationStatus::Completed && $reviewRouteExists)
            <a href="{{ route('engagement.reviews.edit', $consultation->architect_id) }}" class="btn btn-primary btn-sm">Beri ulasan</a>
          @endif
          @if ($isQuick && $inviteArchitect)
            <a href="{{ route('consultation.client.create', $inviteArchitect->id) }}" class="btn btn-primary btn-sm">Ajukan konsultasi berbayar</a>
          @endif
        </div>
      </header>

      @if ($isQuick)
        <p class="ta-chat__banner ta-chat__banner--info">Jawaban otomatis dari sistem. Pertanyaan ini tidak diteruskan ke arsitek.</p>
      @elseif ($status === ConsultationStatus::Requested)
        <p class="ta-chat__banner ta-chat__banner--info">Menunggu tanggapan arsitek.</p>
      @elseif ($status === ConsultationStatus::AwaitingPayment)
        <p class="ta-chat__banner ta-chat__banner--warning">Menunggu pembayaran DP {{ \App\Modules\Catalog\Support\Rupiah::format((int) $consultation->downPayment()) }}. Percakapan dibuka setelah pembayaran diverifikasi.</p>
      @elseif ($status === ConsultationStatus::Rejected)
        <p class="ta-chat__banner ta-chat__banner--danger">Ditolak: {{ $consultation->rejection_reason }}</p>
      @elseif (in_array($status, [ConsultationStatus::Completed, ConsultationStatus::Cancelled], true))
        <p class="ta-chat__banner ta-chat__banner--info">Percakapan ditutup dan hanya bisa dibaca.</p>
      @endif

      <div
        class="chat-window"
        data-chat-poll-url="{{ route('consultation.messages.index', $consultation) }}"
        data-last-id="{{ $lastId }}"
        data-interval="{{ (int) config('teman_arsitek.consultation.poll_interval_seconds') * 1000 }}"
        data-status="{{ $status->value }}"
        data-group-gap="{{ ChatTimeline::groupGapSeconds() }}"
        data-receipt-id="{{ $receiptId ?? 0 }}"
      >
        <ul class="chat-list" aria-live="polite">
          @if ($hasOlder)
            <li class="chat-older-item">
              <a href="{{ route('consultation.show', $consultation) }}?before={{ $messages->first()->id }}" class="chat-older">Muat pesan sebelumnya</a>
            </li>
          @endif
          @forelse ($timeline as $item)
            @if ($item['type'] === 'day')
              <li class="chat-day" data-day="{{ $item['day'] }}"><span>{{ $item['label'] }}</span></li>
            @else
              @include('consultation::chat.message', [
                  'message' => $item['message'],
                  'position' => $item['position'],
                  'avatarPhoto' => $counterpartPhoto,
                  'isLast' => $item['message']->id === $lastId,
                  'receipt' => $item['message']->id === $receiptId ? ($seen ? 'Dilihat' : 'Terkirim') : null,
              ])
            @endif
          @empty
            <li class="chat-empty">
              <span class="chat-empty__icon" aria-hidden="true"><x-icon name="chat" /></span>
              Belum ada pesan.
            </li>
          @endforelse
        </ul>
        <div class="chat-notice" role="status" hidden></div>
      </div>

      <template id="chat-avatar-template">
        <x-avatar :name="$counterpart" :src="$counterpartPhoto" size="sm" />
      </template>

      @if ($status->acceptsMessages())
        <form
          method="POST"
          action="{{ route('consultation.messages.store', $consultation) }}"
          class="chat-composer"
          enctype="multipart/form-data"
          novalidate
          data-image-max-kb="{{ config('teman_arsitek.consultation.attachment_image_max_kb') }}"
          data-video-max-kb="{{ config('teman_arsitek.consultation.attachment_video_max_kb') }}"
          data-document-max-kb="{{ config('teman_arsitek.consultation.attachment_document_max_kb') }}"
        >
          @csrf
          <div class="chat-composer__preview" hidden></div>
          <p class="chat-composer__error" role="alert" hidden></p>
          <div class="chat-composer__bar">
            <label for="chat-attachment" class="chat-composer__icon-btn" title="Lampirkan gambar, video, atau dokumen">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
              <span class="sr-only">Lampirkan gambar, video, atau dokumen (opsional)</span>
            </label>
            <input
              id="chat-attachment"
              class="chat-composer__file"
              type="file"
              name="attachment"
              accept="image/jpeg,image/png,video/mp4,video/webm,video/quicktime,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,.pdf,.doc,.docx"
            >
            <label for="chat-body" class="sr-only">Tulis pesan</label>
            <textarea
              id="chat-body"
              class="chat-composer__input"
              name="body"
              rows="1"
              maxlength="{{ config('teman_arsitek.consultation.message_max_length') }}"
              placeholder="Tulis pesan untuk {{ $counterpart }}"
            >{{ old('body') }}</textarea>
            <button type="submit" class="chat-composer__send" title="Kirim">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.54 21.69a.5.5 0 0 0 .94-.03l6.5-19a.5.5 0 0 0-.64-.64l-19 6.5a.5.5 0 0 0-.03.94l7.93 3.18a2 2 0 0 1 1.11 1.11z"/><path d="m21.85 2.15-10.94 10.94"/></svg>
              <span class="sr-only">Kirim</span>
            </button>
          </div>
          <p class="chat-composer__hint">
            Gambar JPG/PNG maks. {{ $imageMaxMb }} MB · Video MP4/WEBM/MOV maks. {{ $videoMaxMb }} MB · Dokumen PDF/DOC/DOCX maks. {{ $documentMaxMb }} MB<span class="chat-composer__hint-keys"> · Enter untuk kirim, Shift+Enter baris baru</span>
          </p>
        </form>
      @else
        <p class="chat-closed">Percakapan tidak menerima pesan baru.</p>
      @endif
    </section>
  </div>
@endsection
