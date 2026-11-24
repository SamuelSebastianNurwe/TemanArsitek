<?php
include 'config.php';

// Proses pemesanan
$pesan = "";
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_project'])) {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $no_hp = trim($_POST['no_hp']);
    $catatan = trim($_POST['catatan']);
    $id_project = intval($_POST['id_project']);
    // Cari id_user jika sudah login, jika tidak, NULL
    $id_user = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : NULL;

    // Simpan user baru jika belum login
    if (!$id_user) {
        // Cek apakah email sudah ada
        $cek = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '" . mysqli_real_escape_string($koneksi, $email) . "'");
        if (mysqli_num_rows($cek) > 0) {
            $row = mysqli_fetch_assoc($cek);
            $id_user = $row['id'];
        } else {
            $sql = "INSERT INTO users (username, email, password, role, no_hp) VALUES (?, ?, '', 'user', ?)";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param("sss", $nama, $email, $no_hp);
            if ($stmt->execute()) {
                $id_user = $stmt->insert_id;
            }
        }
    }

    // Simpan orderan
    $sql = "INSERT INTO orderan (id_user, id_project, catatan) VALUES (?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("iis", $id_user, $id_project, $catatan);
    if ($stmt->execute()) {
        $pesan = "Pesanan berhasil dikirim! Kami akan segera menghubungi Anda.";
    } else {
        $pesan = "Gagal mengirim pesanan: " . $stmt->error;
    }
}

$query = mysqli_query($koneksi, "SELECT * FROM project WHERE id_project = $id");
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
  <link rel="stylesheet" href="detail_rumah.css" />
</head>
<body>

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
    <?php if ($pesan): ?>
      <div class="alert" style="margin-top:18px; padding:12px; background:#eaffea; color:#1dbf73; border-radius:6px; border:1px solid #b6f5c9; font-size:15px;">
        <?= htmlspecialchars($pesan) ?>
      </div>
    <?php endif; ?>
  </div>
</section>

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

<!-- Modal dan JS tetap -->

<!-- Modal Form Pemesanan ala Fiverr -->
<div id="orderModal" class="modal" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100vw; height:100vh; background:rgba(0,0,0,0.25); justify-content:center; align-items:center;">
  <div style="background:#fff; border-radius:12px; max-width:400px; width:100%; padding:32px 28px; box-shadow:0 8px 32px rgba(0,0,0,0.12); position:relative;">
    <button onclick="closeModal()" style="position:absolute; right:18px; top:18px; background:none; border:none; font-size:22px; color:#888; cursor:pointer;">&times;</button>
    <h2 style="margin-bottom:18px; font-size:1.3rem; color:#222;">Form Pemesanan Project</h2>
    <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
      <input type="hidden" name="id_project" value="<?= $data['id_project'] ?>">
      <div>
        <label for="nama" style="font-weight:500;">Nama Lengkap</label>
        <input type="text" id="nama" name="nama" required style="width:100%; padding:10px; border-radius:6px; border:1px solid #d0d7e2;">
      </div>
      <div>
        <label for="email" style="font-weight:500;">Email</label>
        <input type="email" id="email" name="email" required style="width:100%; padding:10px; border-radius:6px; border:1px solid #d0d7e2;">
      </div>
      <div>
        <label for="no_hp" style="font-weight:500;">No HP</label>
        <input type="text" id="no_hp" name="no_hp" required style="width:100%; padding:10px; border-radius:6px; border:1px solid #d0d7e2;">
      </div>
      <div>
        <label for="catatan" style="font-weight:500;">Catatan / Permintaan Khusus</label>
        <textarea id="catatan" name="catatan" rows="3" style="width:100%; padding:10px; border-radius:6px; border:1px solid #d0d7e2;"></textarea>
      </div>
      <button type="submit" name="order_project" style="padding:12px 0; border-radius:7px; background:linear-gradient(90deg,#1dbf73 0,#0ab08a 100%); color:#fff; font-weight:bold; font-size:16px; border:none; cursor:pointer; margin-top:8px;">Kirim Pesanan</button>
    </form>
  </div>
</div>

<script>
function openModal() {
  document.getElementById('orderModal').style.display = 'flex';
}
function closeModal() {
  document.getElementById('orderModal').style.display = 'none';
}
</script>

</body>
</html>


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

