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
      ['Moderasi Desain', 'catalog.admin.designs.index', 'image', 'catalog.admin.designs*'],
      ['Kategori', 'catalog.admin.categories.index', 'tag', 'catalog.admin.categories*'],
      ['Lokasi', 'catalog.admin.locations.index', 'map-pin', 'catalog.admin.locations*'],
      ['Konsultasi', 'consultation.admin.index', 'chat', 'consultation.admin*'],
      ['Moderasi Ulasan', 'engagement.admin.reviews.index', 'star', 'engagement.admin.reviews*'],
      ['Pemesanan', 'booking.admin.index', 'cart', 'booking.admin*'],
      ['Pembayaran', 'payment.admin.payments.index', 'card', 'payment.admin.payments*'],
      ['Penyaluran Dana', 'payment.admin.payouts.index', 'wallet', 'payment.admin.payouts*'],
      ['Laporan', 'admin.reports', 'chart', 'admin.reports*'],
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
        @foreach ($teamMenu as [$label, $routeName, $icon, $activePattern])
          <li>
            @if (Route::has($routeName))
              @php $isActive = request()->routeIs($activePattern); @endphp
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
