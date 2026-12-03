{{-- Bagian <head> bersama untuk layout panel (admin, arsitek, masuk/daftar). --}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#15803d">
<title>@yield('title', 'Teman Arsitek') · Teman Arsitek</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap">
<link rel="stylesheet" href="{{ asset('style/panel.css') }}">
@stack('styles')
<script src="{{ asset('js/panel.js') }}" defer></script>
