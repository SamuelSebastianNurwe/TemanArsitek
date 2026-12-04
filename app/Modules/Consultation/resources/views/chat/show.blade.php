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

  $status = $consultation->status;
  $isQuick = $consultation->type === ConsultationType::Quick;
  $architectUser = $consultation->architectProfile?->user;
  $counterpart = $isClient ? ($architectUser?->name ?? 'Sistem Teman Arsitek') : $consultation->client->name;
  $lastId = $messages->last()?->id ?? 0;
  $reviewRouteExists = Route::has('engagement.reviews.edit');
  $payRouteExists = Route::has('payment.consultations.create');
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

    <header class="card chat-header">
      <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px">
        <span class="badge badge--neutral">{{ $consultation->type->label() }}</span>
        <x-status-badge :status="$status" />
      </div>
      <h1 class="page-title">{{ $consultation->topic }}</h1>
      <p class="text-muted text-small">
        @if ($isClient && $architectUser && $consultation->architect_id && ! $isQuick)
          Dengan <a href="{{ route('architect.public.show', $consultation->architect_id) }}">{{ $counterpart }}</a>
        @elseif ($isClient && $architectUser && $consultation->architect_id)
          Ditujukan ke <a href="{{ route('architect.public.show', $consultation->architect_id) }}">{{ $counterpart }}</a>
        @else
          Dengan {{ $counterpart }}
        @endif
        @unless ($isQuick)
          · {{ $consultation->package_name }} · {{ $consultation->priceLabel() }}
        @endunless
      </p>
    </header>

    @error('body')
      <x-alert type="danger"><span>{{ $message }}</span></x-alert>
    @enderror
    @error('status')
      <x-alert type="danger"><span>{{ $message }}</span></x-alert>
    @enderror

    @if ($isQuick)
      <x-alert type="info">
        <x-icon name="alert" />
        <span>Jawaban otomatis dari sistem. Pertanyaan ini tidak diteruskan ke arsitek.</span>
      </x-alert>
      @if ($inviteArchitect)
        <a href="{{ route('consultation.client.create', $inviteArchitect->id) }}" class="btn btn-primary">Ajukan konsultasi berbayar</a>
      @endif
    @elseif ($status === ConsultationStatus::Requested)
      <x-alert type="info"><x-icon name="alert" /><span>Menunggu tanggapan arsitek.</span></x-alert>
    @elseif ($status === ConsultationStatus::AwaitingPayment)
      <x-alert type="warning">
        <x-icon name="alert" />
        <span>Menunggu pembayaran DP {{ \App\Modules\Catalog\Support\Rupiah::format((int) $consultation->downPayment()) }}. Percakapan dibuka setelah pembayaran diverifikasi.</span>
      </x-alert>
    @elseif ($status === ConsultationStatus::Rejected)
      <x-alert type="danger"><x-icon name="alert" /><span>Ditolak: {{ $consultation->rejection_reason }}</span></x-alert>
    @elseif (in_array($status, [ConsultationStatus::Completed, ConsultationStatus::Cancelled], true))
      <x-alert type="info"><x-icon name="alert" /><span>Percakapan ditutup dan hanya bisa dibaca.</span></x-alert>
    @endif

    <div style="display: flex; flex-wrap: wrap; gap: 8px">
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
    </div>

    <section
      class="card chat-window"
      aria-label="Percakapan"
      data-chat-poll-url="{{ route('consultation.messages.index', $consultation) }}"
      data-last-id="{{ $lastId }}"
      data-interval="{{ (int) config('teman_arsitek.consultation.poll_interval_seconds') * 1000 }}"
      data-status="{{ $status->value }}"
    >
      @if ($hasOlder)
        <a href="{{ route('consultation.show', $consultation) }}?before={{ $messages->first()->id }}" class="chat-older">Muat pesan sebelumnya</a>
      @endif

      <ul class="chat-list" aria-live="polite">
        @forelse ($messages as $message)
          @include('consultation::chat.message', ['message' => $message, 'isLast' => $loop->last])
        @empty
          <li class="chat-empty text-muted">Belum ada pesan.</li>
        @endforelse
      </ul>
      <div class="alert alert-info chat-notice" role="status" hidden></div>
    </section>

    @if ($status->acceptsMessages())
      <form method="POST" action="{{ route('consultation.messages.store', $consultation) }}" class="card chat-form" novalidate>
        @csrf
        <label for="chat-body" class="form-label">Tulis pesan</label>
        <textarea
          id="chat-body"
          name="body"
          rows="3"
          required
          maxlength="{{ config('teman_arsitek.consultation.message_max_length') }}"
          placeholder="Tulis pesan untuk {{ $counterpart }}"
        >{{ old('body') }}</textarea>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Kirim</button>
        </div>
      </form>
    @else
      <p class="text-muted">Percakapan tidak menerima pesan baru.</p>
    @endif
  </div>
@endsection
