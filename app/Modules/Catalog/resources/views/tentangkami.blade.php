@extends('shared::layouts.public')

@section('title', 'Tentang Kami')

@push('styles')
  <link rel="stylesheet" href="{{ asset('style/catalog-home.css') }}">
@endpush

@section('content')
  <div class="about">
    <section class="about-hero" aria-labelledby="about-title">
      <div class="home-hero__copy">
        <p class="dimension dimension--start">Tentang Kami</p>
        <h1 id="about-title" class="home-hero__title">Rumah yang baik dimulai dari <em>teman</em> yang tepat</h1>
        <p class="about-hero__lead">Teman Arsitek adalah platform yang menghubungkan pengguna dengan arsitek dan desainer interior profesional di seluruh Indonesia. Kami menyediakan portofolio, konsultasi, dan ide desain praktis untuk membantu mewujudkan rumah impian Anda.</p>
      </div>
      <img src="{{ asset('assests/ruangtamu.jpeg') }}" alt="Ruang keluarga dengan sofa abu-abu dan panel kayu vertikal" width="1200" height="630" loading="lazy">
    </section>

    <section class="about-values reveal" aria-labelledby="about-vision">
      <div>
        <h2 id="about-vision" class="sr-only">Visi dan misi</h2>
        <h3>Visi</h3>
        <blockquote class="about-quote">Menjadi mitra terpercaya dalam setiap proyek hunian dengan solusi desain yang inovatif dan ramah anggaran.</blockquote>
      </div>
      <div>
        <h3>Misi</h3>
        <ul>
          <li>Menyediakan akses mudah ke arsitek profesional.</li>
          <li>Menyajikan inspirasi desain yang relevan dan aplikatif.</li>
          <li>Mendukung proses konsultasi yang transparan dan efisien.</li>
        </ul>
      </div>
    </section>

    <section class="home-section reveal" aria-labelledby="about-team">
      <div class="home-section__head">
        <p class="home-section__index">Tim</p>
        <h2 id="about-team" class="section-title">Orang di balik Teman Arsitek</h2>
      </div>
      <ul class="about-team">
        <li>
          <span class="avatar avatar--lg avatar--tone-0" aria-hidden="true">SS</span>
          <div>
            <h3>Samuel Sebastian Nurwe</h3>
            <p>Akun, profil &amp; verifikasi arsitek, portofolio, dasbor admin</p>
          </div>
        </li>
        <li>
          <span class="avatar avatar--lg avatar--tone-2" aria-hidden="true">SD</span>
          <div>
            <h3>Sandro Dellino</h3>
            <p>Katalog desain, pencarian, konsultasi &amp; chat, favorit dan ulasan</p>
          </div>
        </li>
        <li>
          <span class="avatar avatar--lg avatar--tone-5" aria-hidden="true">MA</span>
          <div>
            <h3>Muhammad Azra Pratama</h3>
            <p>Pemesanan, pembayaran DP &amp; pelunasan, progres proyek</p>
          </div>
        </li>
      </ul>
    </section>

    <section class="home-cta reveal" aria-labelledby="about-contact">
      <div>
        <h2 id="about-contact" class="home-cta__title">Ada pertanyaan?</h2>
        <p>Kami senang mendengar dari calon klien maupun arsitek.</p>
      </div>
      <p class="about-contact">
        <a href="mailto:info@temanarsitek.example" class="home-cta__link">info@temanarsitek.example</a>
        <span>+62 812-3456-7890</span>
      </p>
    </section>
  </div>
@endsection
