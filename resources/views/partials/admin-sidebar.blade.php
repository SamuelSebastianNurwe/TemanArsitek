@once
  <style>
    .sidebar .is-disabled {
      display: block;
      color: #6b7280;
      padding: 10px;
      margin-bottom: 6px;
      cursor: not-allowed;
    }

    .sidebar .is-disabled small {
      font-size: 11px;
      margin-left: 4px;
    }

    .sidebar .logout-form button {
      width: 100%;
      text-align: left;
      background: none;
      border: 0;
      color: #cbd5e1;
      font: inherit;
      padding: 10px;
      border-radius: 6px;
      cursor: pointer;
    }

    .sidebar .logout-form button:hover {
      background: #374151;
      color: #fff;
    }
  </style>
@endonce
<div class="sidebar">
  <h2>Admin Panel</h2>
  <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
  <a href="{{ route('admin.users') }}" @class(['active' => request()->routeIs('admin.users')])>Manajemen User</a>
  <a href="{{ route('admin.architects') }}" @class(['active' => request()->routeIs('admin.architects')])>Manajemen Arsitek</a>
  <a href="{{ route('admin.portfolios') }}" @class(['active' => request()->routeIs('admin.portfolios')])>Portofolio</a>
  @foreach ([['Paket Jasa', 'admin.service-packages'], ['Pemesanan', 'admin.orders'], ['Pembayaran', 'admin.payments'], ['Laporan', 'admin.reports']] as [$label, $routeName])
    @if (Route::has($routeName))
      <a href="{{ route($routeName) }}" @class(['active' => request()->routeIs($routeName)])>{{ $label }}</a>
    @else
      <span class="is-disabled" aria-disabled="true">{{ $label }} <small>Segera hadir</small></span>
    @endif
  @endforeach
  <form method="POST" action="{{ route('logout') }}" class="logout-form">
    @csrf
    <button type="submit">Keluar</button>
  </form>
</div>
