@extends('shared::layouts.architect')

@section('title', 'Profil Saya')

@php
  use App\Modules\Architect\Enums\VerificationStatus;

  $status = $profile->verification_status;
  $canEdit = $status->canBeEditedByOwner();
  $canSubmit = $status->canBeSubmitted();
  $maxExperience = config('teman_arsitek.architect.max_experience_years');
@endphp

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">Profil Saya</h1>
      <p class="page-subtitle">Data ini yang dilihat calon klien di halaman profilmu.</p>
    </div>
    <x-status-badge :status="$status" />
  </div>

  <div class="page-stack">
    @switch($status)
      @case(VerificationStatus::Draft)
        <x-alert type="info">
          <x-icon name="info" />
          <span>Profil kamu masih <strong>Draf</strong>. Lengkapi data lalu klik <strong>Ajukan Verifikasi</strong> agar profil tampil ke calon klien.</span>
        </x-alert>
        @break
      @case(VerificationStatus::Pending)
        <x-alert type="warning">
          <x-icon name="clock" />
          <span>
            <span class="alert__title">Profil sedang ditinjau admin.</span>
            Data belum bisa diubah sampai ada keputusan.
            @if ($profile->submitted_at)
              Diajukan {{ $profile->submitted_at->locale('id')->translatedFormat('j F Y') }}.
            @endif
          </span>
        </x-alert>
        @break
      @case(VerificationStatus::Verified)
        <x-alert type="success">
          <x-icon name="shield" />
          <span>Profil kamu sudah <strong>terverifikasi</strong> dan tampil ke calon klien.</span>
        </x-alert>
        @break
      @case(VerificationStatus::Rejected)
        <x-alert type="error">
          <x-icon name="alert" />
          <span>
            <span class="alert__title">Pengajuan verifikasi ditolak admin.</span>
            @if ($profile->latestRejection?->reason)
              Alasan: “{{ $profile->latestRejection->reason }}”<br>
            @endif
            Perbaiki data lalu ajukan ulang.
          </span>
        </x-alert>
        @break
    @endswitch

    <form method="POST" action="{{ route('architect.profile.update') }}" enctype="multipart/form-data" novalidate>
      @csrf
      @method('PUT')

      <fieldset class="fieldset-reset" @disabled(! $canEdit)>
        <legend class="sr-only">Data profil arsitek</legend>

        <div class="profile-layout">
            <section class="card profile-photo profile-layout__photo" aria-labelledby="photo-title">
              <h2 id="photo-title" class="sr-only">Foto profil</h2>
              <x-avatar :name="$profile->user->name" :src="$profile->photoPublicUrl()" size="xl" />
              @if ($canEdit)
                <label class="file-trigger">
                  <input type="file" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-file-label="photo-file-name" aria-describedby="photo-hint">
                  <span class="btn btn-secondary btn-sm"><x-icon name="upload" size="sm" /> {{ $profile->photo_url ? 'Ganti foto' : 'Unggah foto' }}</span>
                </label>
                <span id="photo-file-name" class="file-name" aria-live="polite"></span>
              @endif
              <p id="photo-hint" class="form-hint">Foto profil<span class="form-required" aria-hidden="true">*</span> · JPG atau PNG, maks 5 MB.</p>
              <x-form.error name="photo" />
            </section>

          <section class="card profile-layout__data" aria-labelledby="data-title">
            <h2 id="data-title" class="section-title" style="margin-bottom: 20px">Data Profil</h2>

            <div class="form-grid">
              <x-form.input name="name" label="Nama lengkap" :value="$profile->user->name" required autocomplete="name" maxlength="100" />
              <x-form.input name="specialization" label="Keahlian" :value="$profile->specialization" required maxlength="100" placeholder="mis. Rumah modern tropis" />
              <div class="form-group">
                <label for="location_id">Kota/kabupaten domisili<span class="form-required" aria-hidden="true">*</span></label>
                <select id="location_id" name="location_id" required autocomplete="address-level2" @error('location_id') aria-invalid="true" @enderror class="@error('location_id') is-invalid @enderror">
                  <option value="">Pilih kota/kabupaten</option>
                  @foreach ($locationsByProvince as $province => $locations)
                    <optgroup label="{{ $province }}">
                      @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((int) old('location_id', $profile->location_id) === $location->id)>{{ $location->label() }}</option>
                      @endforeach
                    </optgroup>
                  @endforeach
                </select>
                <x-form.error name="location_id" />
              </div>
              <x-form.input name="experience_years" label="Pengalaman (tahun)" type="number" :value="$profile->experience_years" required min="0" :max="$maxExperience" inputmode="numeric" />
              <x-form.input name="phone" label="Nomor telepon" type="tel" :value="$profile->phone" required autocomplete="tel" maxlength="20" placeholder="mis. 0812-3456-7890" hint="Hanya terlihat oleh pengguna yang sudah masuk." />
              <div class="form-grid__full">
                <x-form.textarea name="bio" label="Bio singkat" :value="$profile->bio" required maxlength="2000" hint="Disarankan 2–5 kalimat: fokus karya, pengalaman, dan cara kamu bekerja dengan klien." placeholder="Ceritakan tentang dirimu sebagai arsitek…" />
              </div>
            </div>

            @if ($canEdit)
              @if ($status === VerificationStatus::Verified)
                <x-alert type="warning" style="margin-top: 20px">
                  <x-icon name="alert" />
                  <span>Menyimpan perubahan akan mengirim profil untuk ditinjau ulang dan menyembunyikannya dari publik sampai disetujui.</span>
                </x-alert>
              @endif

              <div class="form-actions" style="margin-top: 24px">
                <button type="submit" class="btn btn-secondary">Simpan perubahan</button>
                @if ($canSubmit)
                  <button type="submit" name="intent" value="submit" class="btn btn-primary">
                    <x-icon name="shield" size="sm" /> Ajukan Verifikasi
                  </button>
                @endif
              </div>
            @endif
          </section>

          <div class="profile-layout__steps">
            @include('architect::partials.verification-steps')
          </div>
        </div>
      </fieldset>
    </form>
  </div>
@endsection
