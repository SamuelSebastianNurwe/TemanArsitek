{{--
  Sidebar area admin. Cara menambah menu fitur tim (Sandro/Azra): daftarkan route dengan nama
  di daftar $teamMenu; selama route belum ada, menu tampil abu-abu "Segera hadir".
--}}
@php
  $mainMenu = [
      ['Dashboard', 'admin.dashboard', 'grid', 'admin.dashboard'],
      ['Kelola Arsitek', 'admin.architects', 'shield', 'admin.architects*'],
      ['Moderasi Portofolio', 'admin-dashboard.portfolios.index', 'image', 'admin-dashboard.portfolios*'],
      ['Kelola Pengguna', 'admin.users', 'users', 'admin.users*'],
  ];
  $teamMenu = [
      ['Paket Jasa', 'admin.service-packages', 'box'],
      ['Pemesanan', 'admin.orders', 'cart'],
      ['Pembayaran', 'admin.payments', 'card'],
      ['Laporan', 'admin.reports', 'chart'],
  ];
@endphp

<aside id="admin-sidebar" class="admin-sidebar" aria-label="Menu admin">
  <a href="{{ route('admin.dashboard') }}" class="brand">
    <span class="brand__mark"><x-icon name="home" /></span>
    Teman Arsitek
  </a>

  <nav>
    <div class="admin-nav__group">
      <p class="admin-nav__heading">Menu admin</p>
      <ul class="admin-nav__list">
        @foreach ($mainMenu as [$label, $routeName, $icon, $activePattern])
          @php $isActive = request()->routeIs($activePattern); @endphp
          <li>
            <a href="{{ route($routeName) }}" class="admin-nav__link{{ $isActive ? ' is-active' : '' }}"@if ($isActive) aria-current="page"@endif>
              <x-icon :name="$icon" />
              {{ $label }}
            </a>
          </li>
        @endforeach
      </ul>
    </div>

    <div class="admin-nav__group">
      <p class="admin-nav__heading">Fitur tim lain</p>
      <ul class="admin-nav__list">
        @foreach ($teamMenu as [$label, $routeName, $icon])
          <li>
            @if (Route::has($routeName))
              @php $isActive = request()->routeIs($routeName.'*'); @endphp
              <a href="{{ route($routeName) }}" class="admin-nav__link{{ $isActive ? ' is-active' : '' }}"@if ($isActive) aria-current="page"@endif>
                <x-icon :name="$icon" />
                {{ $label }}
              </a>
            @else
              <span class="admin-nav__link is-disabled" aria-disabled="true">
                <x-icon :name="$icon" />
                {{ $label }}
                <span class="soon-tag">Segera hadir</span>
              </span>
            @endif
          </li>
        @endforeach
      </ul>
    </div>
  </nav>

  <div class="admin-nav__footer">
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="logout-button">
        <x-icon name="logout" />
        Keluar
      </button>
    </form>
  </div>
</aside>
