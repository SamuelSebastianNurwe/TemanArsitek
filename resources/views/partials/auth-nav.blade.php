@once
  @push('styles')
    <link rel="stylesheet" href="{{ asset('style/auth.css') }}">
  @endpush
@endonce

@guest
  <a href="{{ route('login') }}">Masuk</a>
  <a href="{{ route('register') }}" class="nav-register">Daftar</a>
@endguest

@auth
  <span class="nav-user">{{ auth()->user()->name }} <small>({{ auth()->user()->role->label() }})</small></span>
  @if (auth()->user()->role !== \App\Enums\UserRole::Client)
    <a href="{{ route(auth()->user()->role->homeRoute()) }}">Dasbor</a>
  @endif
  <form method="POST" action="{{ route('logout') }}" class="nav-logout">
    @csrf
    <button type="submit">Keluar</button>
  </form>
@endauth
