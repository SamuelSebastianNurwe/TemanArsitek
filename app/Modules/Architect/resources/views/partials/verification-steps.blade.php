{{-- Langkah verifikasi (R1): status setiap langkah diturunkan dari status profil. --}}
@php
  use App\Modules\Architect\Enums\VerificationStatus;

  $status = $profile->verification_status;
  $isComplete = $missingFields === [];
  $submitted = in_array($status, [VerificationStatus::Pending, VerificationStatus::Verified], true);

  $steps = [
      ['Lengkapi profil', 'Isi semua kolom bertanda *', $isComplete || $submitted, ! $isComplete && ! $submitted],
      ['Ajukan verifikasi', 'Klik tombol Ajukan Verifikasi', $submitted, $isComplete && ! $submitted],
      ['Ditinjau admin', 'Biasanya 1–2 hari kerja', $status === VerificationStatus::Verified, $status === VerificationStatus::Pending],
      ['Tampil di katalog', 'Profil bisa dilihat calon klien', $status === VerificationStatus::Verified, false],
  ];
@endphp

<section class="card" aria-labelledby="steps-title">
  <h2 id="steps-title" class="section-title" style="margin-bottom: 18px">Langkah verifikasi</h2>
  <ol class="steps">
    @foreach ($steps as $index => [$title, $description, $done, $current])
      <li @class(['step', 'is-done' => $done, 'is-current' => $current]) @if ($current) aria-current="step" @endif>
        <span class="step__marker">
          @if ($done)
            <x-icon name="check" size="sm" />
            <span class="sr-only">Selesai:</span>
          @else
            {{ $index + 1 }}
          @endif
        </span>
        <span>
          <span class="step__title">{{ $title }}</span><br>
          <span class="step__desc">{{ $description }}</span>
        </span>
      </li>
    @endforeach
  </ol>

  @if (! $isComplete && $status->canBeEditedByOwner())
    <div class="alert alert-warning" style="margin-top: 18px">
      <x-icon name="alert" />
      <div>
        <span class="alert__title">Belum lengkap untuk diajukan</span>
        <ul class="missing-list">
          @foreach ($missingFields as $label)
            <li>{{ $label }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  @endif
</section>
