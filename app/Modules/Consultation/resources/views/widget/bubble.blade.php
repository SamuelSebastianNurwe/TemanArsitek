<div
  id="ta-bubble"
  class="ta-bubble"
  hidden
  data-index-url="{{ route('consultation.widget.index') }}"
  data-csrf="{{ csrf_token() }}"
  data-poll="{{ (int) config('teman_arsitek.consultation.poll_interval_seconds') * 1000 }}"
  data-open-poll="{{ (int) config('teman_arsitek.consultation.widget_open_poll_seconds') * 1000 }}"
  data-group-gap="{{ \App\Modules\Consultation\Support\ChatTimeline::groupGapSeconds() }}"
  data-image-max-kb="{{ config('teman_arsitek.consultation.attachment_image_max_kb') }}"
  data-video-max-kb="{{ config('teman_arsitek.consultation.attachment_video_max_kb') }}"
  data-document-max-kb="{{ config('teman_arsitek.consultation.attachment_document_max_kb') }}"
  data-message-max="{{ config('teman_arsitek.consultation.message_max_length') }}"
></div>
<script src="{{ asset('js/consultation-bubble.js') }}" defer></script>
