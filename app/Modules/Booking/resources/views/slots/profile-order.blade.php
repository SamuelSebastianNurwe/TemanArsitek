@php
  $isPreview = request()->routeIs('architect.public.preview');
  $hasProjectPackage = $profile->activeServices->where('type', \App\Modules\Catalog\Enums\ServicePackageType::Project)->isNotEmpty();
  $showButton = $hasProjectPackage
      && ($isPreview || ! auth()->check() || auth()->user()->hasRole(\App\Modules\Shared\Enums\UserRole::Client));
@endphp

@if ($showButton)
  <div class="profile-actions">
    @if ($isPreview)
      <button type="button" class="btn btn-primary btn-block" disabled>Pesan Jasa Arsitek</button>
    @else
      <a href="{{ route('booking.client.create', $profile->id) }}" class="btn btn-primary btn-block">Pesan Jasa Arsitek</a>
    @endif
  </div>
@endif
