@php
  $isLoggedIn = session()->has('username');
  $username = session('username', '');
@endphp

<!-- 🔝 Header -->
<header class="topbar">
  <div class="logo">teman<span>.</span>arsitek</div>
  <nav class="nav-links">
    <a href="{{ route('home') }}">Beranda</a>
    <a href="{{ route('gallery') }}">Gallery</a>
    <a href="#">Furniture</a>
    <a href="{{ route('tentangkami') }}">Tentang Kami</a>

    @if ($isLoggedIn)
      <span style="color: #5a3c1c; margin-right: 10px;">
        👤 {{ e($username) }}
      </span>
      <a href="{{ route('logout') }}" style="color: red; font-weight: bold;">Logout</a>
    @else
      <a href="{{ route('login') }}">Login</a>
    @endif
  </nav>
</header>
