@pushOnce('styles', 'project-progress-css')
  <link rel="stylesheet" href="{{ asset('style/project-progress.css') }}">
@endPushOnce

@php
  $maxMb = intdiv((int) config('teman_arsitek.uploads.max_image_kb'), 1024);
  $maxFiles = (int) config('teman_arsitek.project_progress.max_attachments');
@endphp

<section class="card" id="progres" aria-labelledby="progress-title">
  <h2 id="progress-title" class="section-title" style="margin-bottom: 14px">Progres Proyek</h2>

  @if ($notStarted)
    <p class="text-muted">Progres dimulai setelah DP diverifikasi admin.</p>
  @else
    <div class="progress-meter">
      <div class="progress-meter__label"><span>Pekerjaan selesai</span><strong>{{ $latestPercent }}%</strong></div>
      <div class="progress-meter__track" role="progressbar" aria-label="Progres proyek" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $latestPercent }}">
        <div class="progress-meter__bar" style="width: {{ $latestPercent }}%"></div>
      </div>
    </div>
  @endif

  @if ($canPost)
    <form method="POST" action="{{ route('project-progress.store', $booking->id) }}" enctype="multipart/form-data" class="progress-form" novalidate>
      @csrf
      @error('status')
        <x-alert type="danger"><span>{{ $message }}</span></x-alert>
      @enderror
      <x-form.input name="title" label="Judul pembaruan" required maxlength="150" />
      <x-form.textarea name="description" label="Pekerjaan yang sudah dilakukan" required rows="4" />
      <x-form.input name="percent" label="Progres keseluruhan (%)" type="number" required min="{{ $latestPercent }}" max="100" :value="$latestPercent" />
      <div class="form-group">
        <label for="attachments">Lampiran (JPG atau PNG, maksimal {{ $maxFiles }} berkas, {{ $maxMb }} MB per berkas)</label>
        <input type="file" id="attachments" name="attachments[]" multiple accept=".jpg,.jpeg,.png,image/jpeg,image/png" @class(['is-invalid' => $errors->has('attachments') || $errors->has('attachments.*')])>
        <x-form.error name="attachments" />
        @foreach ($errors->get('attachments.*') as $messages)
          <p class="form-error">{{ $messages[0] }}</p>
        @endforeach
      </div>
      <button type="submit" class="btn btn-primary">Simpan Pembaruan</button>
    </form>
  @endif

  @if ($canComplete)
    <form method="POST" action="{{ route('project-progress.complete', $booking->id) }}" data-confirm="Ajukan pekerjaan selesai? Klien akan diminta membayar pelunasan dan mengonfirmasi." class="progress-form">
      @csrf
      <input type="hidden" name="action" value="complete">
      @if (old('action') === 'complete')
        @error('percent')<p class="form-error" role="alert">{{ $message }}</p>@enderror
      @endif
      <p class="text-muted text-small">Progres sudah 100%. Ajukan selesai agar klien dapat melunasi dan mengonfirmasi.</p>
      <button type="submit" class="btn btn-primary">Ajukan Selesai</button>
    </form>
  @endif

  @if ($timeline->isEmpty())
    @unless ($notStarted)
      <p class="text-muted" style="margin-top: 14px">Belum ada pembaruan progres.</p>
    @endunless
  @else
    <ol class="steps progress-timeline">
      @foreach ($timeline as $update)
        <li @class(['step', 'is-done' => $update->percent >= 100, 'is-current' => $loop->first && $update->percent < 100])>
          <span class="step__marker">{{ $update->percent }}%</span>
          <span class="progress-timeline__body">
            <span class="step__title">{{ $update->title }}</span>
            <span class="step__desc">
              {{ $update->created_at->locale('id')->translatedFormat('d F Y') }}
              @if ($update->author) · {{ $update->author->name }}@endif
            </span>
            <span class="progress-timeline__text">{!! nl2br(e($update->description)) !!}</span>
            @foreach ($update->attachments ?? [] as $index => $attachment)
              <a class="progress-timeline__file text-small" href="{{ route('project-progress.attachments.show', [$update->id, $index]) }}" target="_blank" rel="noopener">
                Lampiran {{ $index + 1 }}: {{ $attachment['name'] }}
              </a>
            @endforeach
          </span>
        </li>
      @endforeach
    </ol>
  @endif
</section>
