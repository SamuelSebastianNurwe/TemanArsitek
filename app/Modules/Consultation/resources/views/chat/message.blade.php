@php
  $isSystem = $message->sender_role === \App\Modules\Consultation\Enums\MessageSenderRole::System;
  $isMine = ! $isSystem && $message->isFrom(auth()->user());
  $variant = $isSystem ? 'system' : ($isMine ? 'mine' : 'other');
  $senderName = $isSystem ? $message->sender_role->label() : $message->sender?->name;
@endphp

<li @class(['chat-message', 'chat-message--'.$variant]) @if ($isLast) id="pesan-terakhir" @endif data-message-id="{{ $message->id }}">
  <div class="chat-bubble">
    <p class="chat-bubble__meta">
      <span class="chat-bubble__name">{{ $senderName }}</span>
      <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</time>
    </p>
    <p class="chat-bubble__body">{!! nl2br(e($message->body)) !!}</p>
  </div>
</li>
