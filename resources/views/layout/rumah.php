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
  <link rel="stylesheet" href="Rumah.css" />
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

<!-- 🔧 Konten Utama -->
<section class="container">
  <h1>3D Modeling & Rendering</h1>
  <p class="subtext">Visualisasikan ide Anda dengan rendering arsitektur 3D realistik.</p>

  <div class="card-grid">


    <!-- 🔹 Dinamis dari Database -->
    <?php while ($row = mysqli_fetch_assoc($result)) : ?>
      <a href="detail_rumah.php?id=<?= $row['id_project'] ?>" class="card">
        <img src="uploads/<?= htmlspecialchars($row['gambar']) ?>" alt="<?= htmlspecialchars($row['judul']) ?>" />
        <div class="info">
          <p class="seller">Arsitek: <?= htmlspecialchars($row['username']) ?></p>
          <h3><?= htmlspecialchars($row['judul']) ?></h3>
          <p class="rating"><i class="fas fa-star"></i> 4.9 (100+)</p>
          <p class="price">From Rp<?= number_format($row['harga_awal'], 0, ',', '.') ?></p>
        </div>
      </a>
    <?php endwhile; ?>
  </div>
</section>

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
