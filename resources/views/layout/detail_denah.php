<?php
include 'config.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query = mysqli_query($koneksi, "SELECT * FROM project WHERE id_project = $id AND kategori = '2D'");

if (!$query || mysqli_num_rows($query) == 0) {
    echo "Project tidak ditemukan.";
    exit;
}

$data = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($data['judul']) ?> - Teman Arsitek</title>
  <link rel="stylesheet" href="detail_rumah.css" /> <!-- kamu bisa ganti nama file jika ada detail_denah.css -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body>

<!-- Header -->
<header class="topbar">
  <div class="logo">teman<span>.</span>arsitek</div>
  <nav class="nav-links">
  <a href="index.php">Beranda</a>
      <a href="gallery.php">Gallery</a>
      <a href="#">Furniture</a>
      <a href="tentangkami.php">Tentang Kami</a>

    <?php if ($isLoggedIn): ?>
      <span style="color: #5a3c1c;">👤 <?= htmlspecialchars($username); ?></span>
      <a href="logout.php" style="color: red; font-weight: bold;">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a>
    <?php endif; ?>
  </nav>
</header>

<!-- Detail Konten -->
<section class="service-detail">
  <div class="gallery">
    <img src="uploads/<?= htmlspecialchars($data['gambar']) ?>" alt="<?= htmlspecialchars($data['judul']) ?>" />
  </div>
  <div class="service-info">
    <h1><?= htmlspecialchars($data['judul']) ?></h1>
    <p class="rating"><i class="fas fa-star"></i> 4.9 (100+)</p>
    <p class="price">Mulai dari <strong>Rp<?= number_format($data['harga_awal'], 0, ',', '.') ?></strong></p>
    <p class="desc"><?= nl2br(htmlspecialchars($data['deskripsi'])) ?></p>
    <button class="btn-order" onclick="openModal()">Pesan Sekarang</button>
  </div>
</section>

<!-- Profil Arsitek -->
<section class="seller-profile">
  <h2>Profil Arsitek</h2>
  <div class="seller-card">
    <img src="aset/orang.jpg" alt="Foto Arsitek" />
    <div class="seller-info">
      <h3>Ahmad Renders</h3>
      <p>Pengalaman 5 tahun dalam desain arsitektur realistik. Klien dari seluruh dunia. Fast response & detail oriented.</p>
      <a href="#">Lihat Portofolio</a>
    </div>
  </div>
</section>

<script>
function openModal() {
  alert("Form pemesanan bisa dibuat di sini.");
}
</script>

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
