<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', 'Teman Arsitek')</title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="{{ asset('style/style.css') }}" />
  @stack('styles')
</head>
<body>

  <!-- 🔝 Header -->
  @include('shared::components.header')

  <!-- Main Content -->
  <main>
    @yield('content')
  </main>

  <!-- 🔚 Footer -->
  @include('shared::components.footer')

  @stack('scripts')
</body>
</html>
