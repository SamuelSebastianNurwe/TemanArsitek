<!DOCTYPE html>
<html lang="id">
<head>
  @include('shared::partials.panel-head')
  <link rel="stylesheet" href="{{ asset('style/auth.css') }}">
</head>
<body class="panel">
  <div class="auth-shell">
    <aside class="auth-hero" aria-hidden="true">
      <a href="{{ route('home') }}" class="brand" tabindex="-1">
        <span class="brand__mark"><x-icon name="home" /></span>
        Teman Arsitek
      </a>
      <div>
        <p class="auth-hero__title">@yield('hero_title')</p>
        <p class="auth-hero__text">@yield('hero_text')</p>
      </div>
      <ul class="auth-hero__points">
        @foreach (['Arsitek diverifikasi admin', 'Portofolio ditinjau sebelum tampil', 'Gratis untuk calon klien'] as $point)
          <li><span class="auth-hero__check"><x-icon name="check" size="sm" /></span> {{ $point }}</li>
        @endforeach
      </ul>
    </aside>

    <main class="auth-main" id="konten">
      <div class="auth-card">
        <a href="{{ route('home') }}" class="brand">
          <span class="brand__mark"><x-icon name="home" /></span>
          Teman Arsitek
        </a>
        @yield('content')
      </div>
    </main>
  </div>
</body>
</html>
