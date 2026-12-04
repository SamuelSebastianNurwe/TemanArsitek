@if (request()->routeIs('architect.public.preview'))
  <button type="button" class="btn btn-secondary btn-block" disabled>Simpan ke Favorit</button>
@else
  @include('engagement::partials.favorite-button', ['target' => $profile])
@endif
