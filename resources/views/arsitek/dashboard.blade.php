@extends('layouts.app')

@section('title', 'Dasbor Arsitek')

@section('content')
  <section style="max-width: 900px; margin: 40px auto; padding: 0 16px;">
    <h1>Halo, {{ auth()->user()->name }}</h1>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-top: 24px;">
      <div style="border: 1px solid #d1d5db; border-radius: 8px; padding: 20px;">
        <h3>Profil &amp; verifikasi</h3>
        <p>Segera tersedia</p>
      </div>
      <div style="border: 1px solid #d1d5db; border-radius: 8px; padding: 20px;">
        <h3>Portofolio</h3>
        <p>Segera tersedia</p>
      </div>
    </div>
  </section>
@endsection
