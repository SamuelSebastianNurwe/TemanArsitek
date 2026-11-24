<?php
session_start();

// Cek apakah user adalah arsitek
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'arsitek') {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Arsitek</title>
  <link rel="stylesheet" href="styleArs.css">
</head>
<body>

  <header class="topbar">
    <div class="logo">teman<span>.</span>arsitek</div>
    <nav class="nav-links">
      <span>👷‍♂️ <?= htmlspecialchars($_SESSION['username']) ?> (Arsitek)</span>
      <a href="logout.php" style="color:red;">Logout</a>
    </nav>
  </header>

  <main class="dashboard">
  

    <div class="dashboard-cards">
      <a href="tambah_project.php" class="card">
        <h2>➕ Tambah Project Baru</h2>
        <p>Buat desain rumah atau bangunan baru untuk ditampilkan.</p>
      </a>

      <a href="daftar_project.php" class="card">
        <h2>📁 Daftar Project Saya</h2>
        <p>Lihat dan kelola proyek-proyek yang sudah kamu buat.</p>
      </a>

      <a href="orderan_masuk.php" class="card">
        <h2>📬 Orderan Masuk</h2>
        <p>Lihat permintaan desain dari pengguna.</p>
      </a>

      <a href="edit_profil.php" class="card">
        <h2>⚙️ Edit Profil</h2>
        <p>Ubah data pribadi, portofolio, atau info kontak.</p>
      </a>
    </div>
  </main>

  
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
