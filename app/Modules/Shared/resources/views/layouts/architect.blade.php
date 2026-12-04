<!DOCTYPE html>
<html lang="id">
<head>
  @include('shared::partials.panel-head')
</head>
<body class="panel">
  <a class="skip-link" href="#konten">Lewati ke konten</a>

  @php
    $architectMenu = [
        ['Profil Saya', 'architect.profile.edit', 'user', 'architect.profile.*'],
        ['Portofolio Saya', 'portfolio.index', 'image', 'portfolio.*'],
        ['Desain Saya', 'catalog.designs.index', 'home', 'catalog.designs.*'],
        ['Layanan & Harga', 'catalog.packages.index', 'card', 'catalog.packages.*'],
        ['Permintaan Konsultasi', 'consultation.architect.index', 'chat', 'consultation.architect.*'],
        ['Pesanan Masuk', 'booking.architect.index', 'cart', 'booking.architect.*'],
        ['Dana Saya', 'payment.architect.payouts.index', 'wallet', 'payment.architect.*'],
        ['Lihat Halaman Publik', 'architect.public.preview', 'eye', 'architect.public.preview'],
    ];
  @endphp

  <header class="topbar">
    <div class="topbar__inner">
      <a href="{{ route('architect.profile.edit') }}" class="brand">
        <span class="brand__mark"><x-icon name="home" /></span>
        Teman Arsitek
      </a>

      <nav class="topnav" aria-label="Menu arsitek">
        @foreach ($architectMenu as [$label, $routeName, $icon, $activePattern])
          @if (Route::has($routeName))
            @php $isActive = request()->routeIs($activePattern); @endphp
            <a href="{{ route($routeName) }}" @class(['topnav__link', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>
              <x-icon :name="$icon" size="sm" />
              {{ $label }}
            </a>
          @else
            <span class="topnav__link is-disabled" aria-disabled="true">
              <x-icon :name="$icon" size="sm" />
              {{ $label }}
              <span class="soon-tag">Segera hadir</span>
            </span>
          @endif
        @endforeach
      </nav>

      <div class="topbar__user">
        <x-avatar :name="auth()->user()->name" :src="auth()->user()->architectProfile?->photoPublicUrl()" size="sm" />
        <span class="topbar__user-name">{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
        </form>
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

  <footer class="site-footer">
    <div class="site-footer__inner">© {{ now()->year }} Teman Arsitek</div>
  </footer>

  @stack('scripts')
</body>
</html>
