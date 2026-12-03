@props(['name', 'profile'])

{{-- Merender semua view yang didaftarkan modul lain untuk slot ini; isi komponen = cadangan bila kosong. --}}
@php $slotViews = app(\App\Modules\Architect\Contracts\PublicProfileSlots::class)->viewsFor($name); @endphp

@forelse ($slotViews as $slotView)
  @include($slotView, ['profile' => $profile])
@empty
  {{ $slot }}
@endforelse
