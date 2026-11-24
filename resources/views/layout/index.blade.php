<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Teman Arsitek - Beranda</title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="Style.css" />
</head>
<body>

  <!-- 🔝 Header -->
  <header class="topbar">
    <div class="logo">teman<span>.</span>arsitek</div>
    <nav class="nav-links">
      <a href="index.php">Beranda</a>
      <a href="gallery.php">Gallery</a>
      <a href="#">Furniture</a>
      <a href="tentangkami.php">Tentang Kami</a>

        <a href="login.php">Login</a>
    </nav>
  </header>

  <!-- 🏡 Welcome Section -->
  <section class="welcome-section">
    <h1>Selamat Datang di Teman Arsitek</h1>
    <div class="suggestion-boxes">
      <a href="rumah.php" class="suggestion-box-link">
        <div class="suggestion-box">
          <h4>DIREKOMENDASIKAN</h4>
          <strong>Konsultasikan Proyek Rumah Anda dengan 3D gambar</strong>
          <p>Dapatkan saran langsung dari arsitek pilihan kami.</p>
        </div>
      </a>

  
  <a href="desaininterior.php" class="suggestion-box-link">    
  <div class="suggestion-box">
  <h4>DIREKOMENDASIKAN</h4>
  <strong>Konsultasi dengan Desainer Interior</strong>
  <p>Dapatkan solusi desain interior langsung dari desainer profesional sesuai kebutuhan Anda.</p>
</div>



      <a href="denah.php" class="suggestion-box-link">
        <div class="suggestion-box">
          <h4>DIREKOMENDASIKAN</h4>
          <strong>Konsultasikan Proyek Rumah Anda dengan denah</strong>
          <p>Dapatkan saran langsung dari arsitek pilihan kami.</p>
        </div>
      </a>
    </div>
  </section>

  
  <!-- ℹ️ Deskripsi Aplikasi -->
  <section class="app-description">
    <h2>Mengapa Teman Arsitek?</h2>
    <p>
      Teman Arsitek adalah platform digital yang menghubungkan Anda dengan arsitek profesional/freelancer terpercaya di seluruh Indonesia.
      Dengan fitur pencarian cerdas, ide desain berbasis AI, dan portofolio lengkap, kami bantu mewujudkan impian rumah Anda
      secara efisien, terjangkau, dan transparan.
    </p>
  </section>

<!-- 🎥 Foto 1 (Foto kiri, teks kanan) -->
<section style="padding: 50px; background-color: #f8f8f8;">
  <div style="display: flex; align-items: center; gap: 30px; flex-wrap: wrap;">
    
    <!-- Foto -->
    <div style="flex: 1; min-width: 300px;">
      <img src="{{ asset('assests/rumah2.jpg') }}" alt="Inspirasi Rumah" style="width: 100%; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
    </div>

    <!-- Teks -->
    <div style="flex: 1; min-width: 300px;">
      <h2 style="font-size: 24px; font-weight: bold; color: #333; margin-bottom: 15px;">
        Lihat Inspirasi Rumah Impian Anda
      </h2>
      <p style="font-size: 16px; color: #555; line-height: 1.8; margin-bottom: 15px; text-align: justify;">
        Teman Arsitek menyajikan koleksi inspirasi rumah yang dirancang oleh arsitek profesional. 
        Setiap desain menampilkan tata letak, detail eksterior, hingga interior dengan visual yang memukau.
      </p>
      <p style="font-size: 16px; color: #555; line-height: 1.8; text-align: justify;">
        Dapatkan gambaran nyata dan ide segar untuk mewujudkan rumah impian Anda, bahkan sebelum proses pembangunan dimulai.
      </p>
    </div>
    
  </div>
  <a href="rumah.php" class="btn-selengkapnya">Lihat Selengkapnya</a>
</section>




<!-- 🖼️ Gambar 2 (Teks kiri, gambar kanan) -->
<section style="padding: 50px; background-color: #f8f8f8;">
  <div style="display: flex; align-items: center; gap: 30px; flex-wrap: wrap;">
    
    <!-- Teks -->
    <div style="flex: 1; min-width: 300px;">
      <h2 style="font-size: 24px; font-weight: bold; color: #333; margin-bottom: 15px;">
        Lihat Inspirasi Rumah Impian Anda
      </h2>
      <p style="font-size: 16px; color: #555; line-height: 1.8; margin-bottom: 15px; text-align: justify;">
        Teman Arsitek menyajikan koleksi inspirasi rumah yang dirancang oleh arsitek profesional. 
        Setiap desain menampilkan tata letak, detail eksterior, hingga interior dengan visual yang memukau.
      </p>
      <p style="font-size: 16px; color: #555; line-height: 1.8; text-align: justify;">
        Dapatkan gambaran nyata dan ide segar untuk mewujudkan rumah impian Anda, bahkan sebelum proses pembangunan dimulai.
      </p>
    </div>

    <!-- Gambar di kanan -->
    <div style="flex: 1; min-width: 300px;">
      <img src="{{ asset('assests/rumah3.jpg') }}" alt="Inspirasi Rumah" style="width: 100%; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
    </div>
    
  </div>
</section>


  <!-- 🎥 Video 3 (Video kiri, teks kanan) -->
  <section style="padding: 50px; background-color: #f8f8f8;">
    <div style="display: flex; align-items: center; gap: 30px; flex-wrap: wrap;">
      <div style="flex: 1; min-width: 300px;">
        <video width="100%" controls>
          <source src="/ video/rumahvideo.mp4" type="video/mp4">
          Browser Anda tidak mendukung video HTML5.
        </video>
      </div>
      <div style="flex: 1; min-width: 300px;">
        <h2 style="font-size: 24px; font-weight: bold; color: #333; margin-bottom: 15px;">
          Lihat Inspirasi Rumah Impian Anda
        </h2>
        <p style="font-size: 16px; color: #555; line-height: 1.6; margin-bottom: 15px;">
          Teman Arsitek menyajikan koleksi video inspirasi rumah yang dirancang oleh arsitek profesional. 
          Setiap video menampilkan desain, tata letak, hingga detail eksterior dan interior dengan visual yang memukau.
        </p>
        <p style="font-size: 16px; color: #555; line-height: 1.6;">
          Dapatkan gambaran nyata dan ide segar untuk mewujudkan rumah impian Anda, bahkan sebelum proses pembangunan dimulai.
        </p>
      </div>
    </div>
  </section>



  <!-- 🔚 Footer -->
  <footer class="site-footer">
    <div class="footer-content">
      <div class="footer-left">
        <h3>Teman Arsitek</h3>
        <p>Solusi cerdas untuk proyek rumah impian Anda.</p>
      </div>
      <div class="footer-right">
        <ul class="footer-links">
          <li><a href="#">Tentang Kami</a></li>
          <li><a href="#">Kontak</a></li>
          <li><a href="#">Privasi</a></li>
          <li><a href="#">Bantuan</a></li>
        </ul>
        <div class="social-icons">
          <a href="#"><i class="fab fa-facebook-f"></i></a>
          <a href="#"><i class="fab fa-instagram"></i></a>
          <a href="#"><i class="fab fa-twitter"></i></a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; 2025 Teman Arsitek. All rights reserved.</p>
    </div>
  </footer>

</body>
</html>
