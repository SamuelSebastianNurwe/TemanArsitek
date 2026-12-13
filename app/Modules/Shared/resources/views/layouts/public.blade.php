<!DOCTYPE html>
<html lang="id">
<head>
  @include('shared::partials.panel-head')
  <link rel="stylesheet" href="{{ asset('style/public.css') }}">
</head>
<body class="panel public">
  <a class="skip-link" href="#konten">Lewati ke konten</a>

  @php
    $publicMenu = [
        ['Beranda', 'home'],
        ['Arsitek', 'architect.public.index'],
        ['Cari Desain', 'search.index'],
        ['Tentang Kami', 'tentangkami'],
    ];
    $currentUser = auth()->user();
    $clientMenu = [
        ['Konsultasi Saya', 'consultation.client.index'],
        ['Favorit Saya', 'engagement.favorites.index'],
        ['Pesanan Saya', 'booking.client.index'],
        ['Pembayaran', 'payment.client.index'],
    ];
  @endphp

  <header class="topbar">
    <div class="topbar__inner">
      <a href="{{ route('home') }}" class="brand">
        <span class="brand__mark"><x-icon name="home" /></span>
        Teman Arsitek
      </a>

      <nav class="topnav" aria-label="Menu utama">
        @foreach ($publicMenu as [$label, $routeName])
          @if (Route::has($routeName))
            @php $isActive = request()->routeIs($routeName); @endphp
            <a href="{{ route($routeName) }}" @class(['topnav__link', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>{{ $label }}</a>
          @endif
        @endforeach
      </nav>

      <div class="topbar__user">
        @if ($currentUser)
          @if ($currentUser->role === \App\Modules\Shared\Enums\UserRole::Client)
            @foreach ($clientMenu as [$label, $routeName])
              @if (Route::has($routeName))
                @php $isActive = request()->routeIs($routeName); @endphp
                <a href="{{ route($routeName) }}" @class(['topnav__link', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>{{ $label }}</a>
              @endif
            @endforeach
          @endif
          <span class="topbar__user-name">{{ $currentUser->name }}</span>
          @unless ($currentUser->role === \App\Modules\Shared\Enums\UserRole::Client)
            <a href="{{ route($currentUser->role->homeRoute()) }}" class="btn btn-secondary btn-sm">Dasbor</a>
          @endunless
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
          </form>
        @else
          <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">Masuk</a>
          <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
        @endif
      </div>
    </div>
  </header>

  <main id="konten" class="architect-content" tabindex="-1">
    @if (session('status'))
      <x-alert type="success" class="page-flash">
        <x-icon name="check" />
        <span>{{ session('status') }}</span>
      </x-alert>
    @endif

    @yield('content')
  </main>

  <footer class="site-footer site-footer--public">
    <div class="site-footer__inner">
      <div class="site-footer__brand">
        <p class="site-footer__name">Teman Arsitek</p>
        <p>Mempertemukan pemilik rumah dengan arsitek yang sudah diverifikasi, dari konsultasi pertama sampai serah terima.</p>
      </div>
      <nav class="site-footer__nav" aria-label="Tautan footer">
        <p class="site-footer__heading">Jelajahi</p>
        @foreach ($publicMenu as [$label, $routeName])
          @if (Route::has($routeName))
            <a href="{{ route($routeName) }}">{{ $label }}</a>
          @endif
        @endforeach
      </nav>
      @guest
        <nav class="site-footer__nav" aria-label="Akun">
          <p class="site-footer__heading">Akun</p>
          <a href="{{ route('login') }}">Masuk</a>
          <a href="{{ route('register') }}">Daftar sebagai klien atau arsitek</a>
        </nav>
      @endguest
    </div>
    <p class="site-footer__legal">© {{ now()->year }} Teman Arsitek · Proyek Inovasi II, D4 Sistem Informasi Kota Cerdas, Telkom University</p>
  </footer>

  @stack('scripts')
</body>
</html>
