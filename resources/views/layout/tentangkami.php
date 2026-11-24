<?php
include 'config.php';

// Ambil data project kategori 3D dari database
$result = mysqli_query($koneksi, "SELECT project.*, users.username FROM project JOIN users ON project.id_arsitek = users.id WHERE project.kategori = '3D'");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Teman Arsitek - Gambar 3D</title>

  <!-- Font Awesome & CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="tk.css" />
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

    <?php if ($isLoggedIn): ?>
      <span style="color: #5a3c1c; margin-right: 10px;">👤 <?= htmlspecialchars($username); ?></span>
      <a href="logout.php" style="color: red; font-weight: bold;">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a>
    <?php endif; ?>
  </nav>
</header>


<!-- main -->
<div class="container">

  <div class="about-section">
    <h2>Tentang Kami</h2>
    <p><strong>Teman Arsitek</strong> adalah platform digital yang mempertemukan masyarakat dengan arsitek dan desainer interior profesional. 
    Kami hadir untuk mempermudah Anda dalam mencari inspirasi, melihat portofolio, hingga melakukan konsultasi langsung dengan arsitek terpercaya.</p>
  </div>

  <div class="about-section">
    <h2>Visi & Misi</h2>
    <p><strong>Visi:</strong> Menjadi platform terpercaya dalam menyediakan layanan arsitektur & desain interior untuk semua kalangan.</p>
    <p><strong>Misi:</strong></p>
    <ul>
      <li>Menghubungkan masyarakat dengan arsitek berkualitas.</li>
      <li>Menyediakan inspirasi desain rumah melalui galeri portofolio.</li>
      <li>Memberikan layanan konsultasi yang cepat dan transparan.</li>
      <li>Memajukan industri arsitektur melalui teknologi digital.</li>
    </ul>
  </div>

  <div class="about-section">
    <h2>Tim Kami</h2>
    <div class="team">
      <div class="team-card">
        <img src="img/team1.jpg" alt="CEO">
        <h4>Sandro Delino</h4>
        <p>UI/UX Designer</p>
      </div>
      <div class="team-card">
        <img src="img/team2.jpg" alt="CTO">
        <h4>M Azra P</h4>
        <p>front end</p>
      </div>
      <div class="team-card">
        <img src="img/team3.jpg" alt="UI Designer">
        <h4>Samuel Sbastian N</h4>
        <p>Backend</p>
      </div>
    </div>
  </div>

</div>



<!-- Footer -->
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

