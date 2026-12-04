@if (! auth()->check() || auth()->user()->hasRole(\App\Modules\Shared\Enums\UserRole::Client))
  <a href="{{ route('booking.client.create', ['architectProfile' => $design->architect_id, 'desain' => $design->id]) }}" class="btn btn-primary btn-block">Pesan desain ini</a>
@endif
