@php
  use App\Modules\Consultation\Enums\AttachmentType;
  use App\Modules\Consultation\Enums\MessageSenderRole;
  use App\Modules\Consultation\Support\ChatTimeline;

  $isSystem = $message->sender_role === MessageSenderRole::System;
  $isMine = ! $isSystem && $message->isFrom(auth()->user());
  $variant = $isSystem ? 'system' : ($isMine ? 'mine' : 'other');
  $position ??= ChatTimeline::SINGLE;
  $endsGroup = in_array($position, [ChatTimeline::SINGLE, ChatTimeline::LAST], true);
  $senderName = $isSystem ? $message->sender_role->label() : ($message->sender?->name ?? 'Pengguna');
  $fullTime = \App\Modules\Consultation\Support\LocalTime::dateTime($message->created_at);
  $shortTime = \App\Modules\Consultation\Support\LocalTime::time($message->created_at);
  $attachmentUrl = $message->hasAttachment() ? route('consultation.messages.attachment', [$message->consultation_id, $message->id]) : null;
@endphp

<li
  @class(['chat-message', 'chat-message--'.$variant, 'chat-message--'.$position])
  @if ($isLast ?? false) id="pesan-terakhir" @endif
  data-message-id="{{ $message->id }}"
  data-sender-key="{{ ChatTimeline::senderKey($message) }}"
  data-day="{{ ChatTimeline::day($message->created_at) }}"
  data-time="{{ $message->created_at->getTimestamp() }}"
>
  @if ($isSystem)
    <div class="chat-system">
      <span class="chat-system__label">{{ $senderName }} · <time datetime="{{ $message->created_at->toIso8601String() }}" title="{{ $fullTime }}">{{ $shortTime }}</time></span>
      <p class="chat-bubble__body">{!! nl2br(e($message->body)) !!}</p>
    </div>
  @else
    @unless ($isMine)
      <span class="chat-message__avatar" aria-hidden="true">
        @if ($endsGroup)
          <x-avatar :name="$senderName" :src="$avatarPhoto ?? null" size="sm" />
        @endif
      </span>
    @endunless
    <div class="chat-message__stack">
      <span class="sr-only">{{ $isMine ? 'Anda' : $senderName }}, {{ $fullTime }}:</span>
      @if ($attachmentUrl && $message->attachment_type === AttachmentType::Document)
        <a
          class="chat-file"
          href="{{ $attachmentUrl }}"
          @if ($message->attachmentOpensInline()) target="_blank" rel="noopener" @else download @endif
          title="{{ $message->attachment_name }}"
        >
          <span @class(['chat-file__icon', 'chat-file__icon--pdf' => $message->attachmentExtensionLabel() === 'PDF']) aria-hidden="true">{{ $message->attachmentExtensionLabel() }}</span>
          <span class="chat-file__info">
            <span class="chat-file__name">{{ $message->attachment_name }}</span>
            <span class="chat-file__meta">Dokumen {{ $message->attachmentExtensionLabel() }} · {{ $message->attachmentSizeLabel() }}</span>
          </span>
          <span class="chat-file__action">{{ $message->attachmentOpensInline() ? 'Buka' : 'Unduh' }}</span>
        </a>
      @elseif ($attachmentUrl)
        <div class="chat-media" title="{{ $message->attachment_type->label() }} · {{ $message->attachmentSizeLabel() }}">
          @if ($message->attachment_type === AttachmentType::Video)
            <video class="chat-media__item" src="{{ $attachmentUrl }}" controls preload="metadata" playsinline></video>
          @else
            <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener">
              <img class="chat-media__item" src="{{ $attachmentUrl }}" alt="{{ $message->attachment_name }}" loading="lazy">
            </a>
          @endif
          <span class="chat-media__tag">{{ $message->attachment_type->label() }} · {{ $message->attachmentSizeLabel() }}</span>
        </div>
      @endif
      @if ($message->body !== '')
        <div class="chat-bubble" title="{{ $fullTime }}">
          <p class="chat-bubble__body">{!! nl2br(e($message->body)) !!}</p>
        </div>
      @endif
      @if ($endsGroup)
        <time class="chat-message__time" datetime="{{ $message->created_at->toIso8601String() }}" title="{{ $fullTime }}">{{ $shortTime }}</time>
      @endif
      @if ($receipt ?? null)
        <span class="chat-receipt @if ($receipt === 'Dilihat') chat-receipt--seen @endif">{{ $receipt }}</span>
      @endif
    </div>
  @endif
</li>
