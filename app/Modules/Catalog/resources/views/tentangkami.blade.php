@extends('shared::layouts.app')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/tk.css') }}">
@endpush

@section('title', 'Tentang Kami - Teman Arsitek')

@section('content')
  <main class="container">
    <h2>Tentang Kami</h2>

    <div class="about-section">
      <p>
        Teman Arsitek adalah platform yang menghubungkan pengguna dengan arsitek dan desainer interior profesional di seluruh Indonesia. Kami menyediakan portofolio, konsultasi, dan ide desain praktis untuk membantu mewujudkan rumah impian Anda.
      </p>

      <h3 style="margin-top:18px; color:#333;">Visi</h3>
      <p>Menjadi mitra terpercaya dalam setiap proyek hunian dengan solusi desain yang inovatif dan ramah anggaran.</p>

      <h3 style="margin-top:12px; color:#333;">Misi</h3>
      <ul style="margin-left:18px;">
        <li>Menyediakan akses mudah ke arsitek profesional.</li>
        <li>Menyajikan inspirasi desain yang relevan dan aplikatif.</li>
        <li>Mendukung proses konsultasi yang transparan dan efisien.</li>
      </ul>
    </div>

    <section class="about-section">
      <h3 style="margin-bottom:12px;">Tim Kami</h3>
      <div class="team">
        <div class="team-card">
          <img src="{{ asset('assests/orang.jpg') }}" alt="Tim">
          <h4>Tim Teman Arsitek</h4>
          <p>Arsitek & Desainer</p>
        </div>
        <div class="team-card">
          <img src="{{ asset('assests/orang.jpg') }}" alt="Anggota">
          <h4>Anggota</h4>
          <p>Designer Interior</p>
        </div>
        <div class="team-card">
          <img src="{{ asset('assests/orang.jpg') }}" alt="Anggota">
          <h4>Anggota</h4>
          <p>Manajemen Proyek</p>
        </div>
      </div>
    </section>

    <section class="about-section">
      <h3>Kontak</h3>
      <p>Email: <a href="mailto:info@temanarsitek.example">info@temanarsitek.example</a></p>
      <p>Telepon: +62 812-3456-7890</p>
    </section>
  </main>
@endsection
