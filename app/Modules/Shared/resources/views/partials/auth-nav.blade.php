@once
  <style>
    .auth-nav-user small {
      color: #666;
    }

    .auth-nav-logout {
      display: inline;
      margin: 0;
    }

    .auth-nav-logout button {
      background: none;
      border: 0;
      padding: 0;
      font: inherit;
      color: #c62828;
      font-weight: 600;
      cursor: pointer;
    }

    .auth-nav-register {
      color: #2e7d32;
      font-weight: 600;
    }
  </style>
@endonce

@guest
  <a href="{{ route('login') }}">Masuk</a>
  <a href="{{ route('register') }}" class="auth-nav-register">Daftar</a>
@endguest

@auth
  <span class="auth-nav-user">{{ auth()->user()->name }} <small>({{ auth()->user()->role->label() }})</small></span>
  @if (auth()->user()->role !== \App\Modules\Shared\Enums\UserRole::Client)
    <a href="{{ route(auth()->user()->role->homeRoute()) }}">Dasbor</a>
  @endif
  <form method="POST" action="{{ route('logout') }}" class="auth-nav-logout">
    @csrf
    <button type="submit">Keluar</button>
  </form>
@endauth
