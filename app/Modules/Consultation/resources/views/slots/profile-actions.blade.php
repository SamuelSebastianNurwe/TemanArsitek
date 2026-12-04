@php
  $isPreview = request()->routeIs('architect.public.preview');
  $cheapest = app(\App\Modules\Consultation\Services\ConsultationService::class)
      ->consultationPackages($profile)->sortBy('price_min')->first();
  $consultUrl = route('consultation.client.create', $profile->id);
  $quickUrl = route('consultation.quick.create', ['arsitek' => $profile->id]);
  $showButtons = $isPreview || ! auth()->check() || auth()->user()->hasRole(\App\Modules\Shared\Enums\UserRole::Client);
@endphp

@if ($showButtons)
  <div class="profile-actions">
    @if ($cheapest)
      @if ($isPreview)
        <button type="button" class="btn btn-primary btn-block" disabled>Ajukan Konsultasi</button>
      @else
        <a href="{{ $consultUrl }}" class="btn btn-primary btn-block">Ajukan Konsultasi</a>
      @endif
      <p class="text-muted">mulai {{ \App\Modules\Catalog\Support\Rupiah::format($cheapest->price_min) }}</p>
    @endif

    @if ($isPreview)
      <button type="button" class="btn btn-secondary btn-block" disabled>Tanya Singkat (gratis)</button>
    @else
      <a href="{{ $quickUrl }}" class="btn btn-secondary btn-block">Tanya Singkat (gratis)</a>
    @endif
  </div>
@else
  <p class="text-muted">Fitur ini untuk akun klien.</p>
@endif
