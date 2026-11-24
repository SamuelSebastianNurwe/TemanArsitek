<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Manajemen Arsitek - Admin</title>

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: Arial, sans-serif;
    }

    body {
      background: #f4f6f9;
    }

    /* ===== Sidebar ===== */
    .sidebar {
      width: 240px;
      height: 100vh;
      background: #1f2937;
      color: #fff;
      position: fixed;
      padding: 20px;
    }

    .sidebar h2 {
      text-align: center;
      margin-bottom: 30px;
    }

    .sidebar a {
      display: block;
      color: #cbd5e1;
      text-decoration: none;
      padding: 10px;
      margin-bottom: 6px;
      border-radius: 6px;
    }

    .sidebar a:hover {
      background: #374151;
      color: #fff;
    }

    .sidebar a.active {
      background: #2563eb;
      color: #fff;
    }

    /* ===== Main Content ===== */
    .main {
      margin-left: 240px;
      padding: 25px;
    }

    .container {
      background: #ffffff;
      padding: 25px;
      border-radius: 10px;
      max-width: 1100px;
    }

    h2 {
      margin-bottom: 20px;
    }

    .top-bar {
      display: flex;
      justify-content: space-between;
      margin-bottom: 15px;
    }

    .top-bar input {
      width: 280px;
      padding: 8px 12px;
      border-radius: 6px;
      border: 1px solid #ccc;
    }

    .btn-primary {
      background: #2563eb;
      color: white;
      border: none;
      padding: 8px 14px;
      border-radius: 6px;
      cursor: pointer;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    table thead {
      background: #f1f5f9;
    }

    table th, table td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid #e5e7eb;
    }

    .status {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      color: white;
    }

    .status.aktif {
      background: #10b981;
    }

    .status.pending {
      background: #f59e0b;
    }

    .status.nonaktif {
      background: #ef4444;
    }

    .btn-verify {
      background: #16a34a;
      color: white;
      border: none;
      padding: 6px 10px;
      border-radius: 5px;
      cursor: pointer;
    }

    .btn-detail {
      background: #0284c7;
      color: white;
      border: none;
      padding: 6px 10px;
      border-radius: 5px;
      cursor: pointer;
    }

    .btn-delete {
      background: #dc2626;
      color: white;
      border: none;
      padding: 6px 10px;
      border-radius: 5px;
      cursor: pointer;
    }

    button:hover {
      opacity: 0.9;
    }
  </style>
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="manajemenuser.php">Manajemen User</a>
    <a href="manajemenArsitek.php" class="active">Manajemen Arsitek</a>
    <a href="portofolio.php">Portofolio</a>
    <a href="paketjasa.php">Paket Jasa</a>
    <a href="manajemenpemesanan.php">Pemesanan</a>
    <a href="manajemenpembayaran.php">Pembayaran</a>
    <a href="laporan.php">Laporan</a>
    <a href="#">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="main">
  <div class="container">
    <h2>Manajemen Arsitek</h2>

    <div class="top-bar">
      <input type="text" placeholder="Cari arsitek...">
      <button class="btn-primary">Tambah Arsitek</button>
    </div>

    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Nama</th>
          <th>Spesialis</th>
          <th>Pengalaman</th>
          <th>Rating</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>1</td>
          <td>Budi Santoso</td>
          <td>3D</td>
          <td>5 Tahun</td>
          <td>4.8</td>
          <td><span class="status pending">Pending</span></td>
          <td>
            <button class="btn-verify">Verifikasi</button>
            <button class="btn-detail">Detail</button>
            <button class="btn-delete">Hapus</button>
          </td>
        </tr>
        <tr>
          <td>2</td>
          <td>Dina Putri</td>
          <td>2D</td>
          <td>3 Tahun</td>
          <td>4.6</td>
          <td><span class="status aktif">Aktif</span></td>
          <td>
            <button class="btn-detail">Detail</button>
            <button class="btn-delete">Nonaktifkan</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  </div>

</body>
</html>
