<!-- 🔝 Header -->
<header class="topbar">
  <div class="logo">teman<span>.</span>arsitek</div>
  <nav class="nav-links">
    <a href="{{ route('home') }}">Beranda</a>
    <a href="{{ route('gallery') }}">Gallery</a>
    <a href="#">Furniture</a>
    <a href="{{ route('tentangkami') }}">Tentang Kami</a>

    @include('shared::partials.auth-nav')
  </nav>
</header>
