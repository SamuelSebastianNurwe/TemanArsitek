<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Teman Arsitek - Beranda</title>

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="di.css" />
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

<div class="container">
  <h2 style="margin-bottom:20px; color:#333;">Pilih Desainer Interior</h2>

  <!-- Card Desainer 1 -->
  <div class="designer-card">
    <div class="designer-photo">
      <img src="aset/orang.jpg" alt="Desainer Interior">
    </div>
    <div class="designer-info">
      <h2>Rina Kartika</h2>
      <p>Spesialis desain ruang keluarga dan kamar tidur dengan gaya minimalis modern. Pengalaman 5 tahun dalam interior rumah tinggal.</p>
      
      <div class="portfolio">
        <img src="img/porto1.jpg" alt="Portofolio">
        <img src="img/porto2.jpg" alt="Portofolio">
        <img src="img/porto3.jpg" alt="Portofolio">
      </div>

      <a href="chat.php?desainer=rina" class="consult-btn">Konsultasi Sekarang</a>
    </div>
  </div>

  <!-- Card Desainer 2 -->
  <div class="designer-card">
    <div class="designer-photo">
    <img src="aset/orang.jpg" alt="Desainer Interior">
    </div>
    <div class="designer-info">
      <h2>Andi Pratama</h2>
      <p>Berfokus pada desain dapur & ruang makan dengan sentuhan kontemporer dan material alami. Banyak mengerjakan proyek apartemen.</p>
      
      <div class="portfolio">
        <img src="img/porto4.jpg" alt="Portofolio">
        <img src="img/porto5.jpg" alt="Portofolio">
        <img src="img/porto6.jpg" alt="Portofolio">
      </div>

      <a href="chat.php?desainer=andi" class="consult-btn">Konsultasi Sekarang</a>
    </div>
  </div>

</div>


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
    <!-- tutup footer -->
</body>
</html>