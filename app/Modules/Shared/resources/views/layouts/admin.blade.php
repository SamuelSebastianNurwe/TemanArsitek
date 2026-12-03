<!DOCTYPE html>
<html lang="id">
<head>
  @include('shared::partials.panel-head')
</head>
<body class="panel">
  <a class="skip-link" href="#konten">Lewati ke konten</a>

  <div class="admin-shell" data-admin-shell>
    @include('shared::partials.admin-sidebar')
    <div class="admin-backdrop" data-nav-close aria-hidden="true"></div>

    <div class="admin-main">
      <header class="admin-header">
        <button type="button" class="icon-button nav-toggle" data-nav-toggle aria-controls="admin-sidebar" aria-expanded="false">
          <x-icon name="menu" />
          <span class="sr-only">Buka menu</span>
        </button>
        <div class="admin-header__titles">
          <h1 class="admin-header__title">@yield('page_title')</h1>
          @hasSection('page_subtitle')
            <p class="admin-header__subtitle">@yield('page_subtitle')</p>
          @endif
        </div>
        <div class="admin-header__user">
          <x-avatar :name="auth()->user()->name" size="sm" />
          <span class="admin-header__user-text">
            <span class="admin-header__user-name">{{ auth()->user()->name }}</span>
            <span class="admin-header__user-email">{{ auth()->user()->email }}</span>
          </span>
        </div>
      </header>

      <main id="konten" class="admin-content" tabindex="-1">
        @if (session('status'))
          <x-alert type="success" class="page-flash">
            <x-icon name="check" />
            <span>{{ session('status') }}</span>
          </x-alert>
        @endif

        @yield('content')
      </main>
    </div>
  </div>

  @stack('scripts')
</body>
</html>
