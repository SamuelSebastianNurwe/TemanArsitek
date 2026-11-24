<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Manajemen Pembayaran - Admin</title>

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
      max-width: 1200px;
    }

    h2 {
      margin-bottom: 20px;
    }

    .top-bar {
      display: flex;
      justify-content: space-between;
      margin-bottom: 15px;
    }

    .top-bar input,
    .top-bar select {
      padding: 8px 12px;
      border-radius: 6px;
      border: 1px solid #ccc;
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

    .status.menunggu {
      background: #f59e0b;
    }

    .status.berhasil {
      background: #10b981;
    }

    .status.gagal {
      background: #ef4444;
    }

    .method {
      font-weight: bold;
      color: #2563eb;
    }

    .btn-detail {
      background: #0284c7;
      color: white;
      border: none;
      padding: 6px 10px;
      border-radius: 5px;
      cursor: pointer;
    }

    .btn-verifikasi {
      background: #16a34a;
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
    <a href="manajemenArsitek.php">Manajemen Arsitek</a>
    <a href="portofolio.php">Portofolio</a>
    <a href="paketjasa.php">Paket Jasa</a>
    <a href="manajemenpemesanan.php">Pemesanan</a>
    <a href="manajemenpembayaran.php" class="active">Pembayaran</a>
    <a href="laporan.php">Laporan</a>
    <a href="#">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="main">
    <div class="container">
      <h2>Manajemen Pembayaran</h2>

      <div class="top-bar">
        <input type="text" placeholder="Cari pembayaran...">
        <select>
          <option>Semua Status</option>
          <option>Menunggu</option>
          <option>Berhasil</option>
          <option>Gagal</option>
        </select>
      </div>

      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>User</th>
            <th>Paket</th>
            <th>Metode</th>
            <th>Total</th>
            <th>Tanggal</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>#PAY001</td>
            <td>Sari Putri</td>
            <td>Paket Interior 3D</td>
            <td class="method">Transfer Bank</td>
            <td>Rp 3.500.000</td>
            <td>12-12-2025</td>
            <td><span class="status menunggu">Menunggu</span></td>
            <td>
              <button class="btn-detail">Detail</button>
              <button class="btn-verifikasi">Verifikasi</button>
            </td>
          </tr>
          <tr>
            <td>#PAY002</td>
            <td>Andi Wijaya</td>
            <td>Paket Rumah Minimalis</td>
            <td class="method">E-Wallet</td>
            <td>Rp 5.000.000</td>
            <td>11-12-2025</td>
            <td><span class="status berhasil">Berhasil</span></td>
            <td>
              <button class="btn-detail">Detail</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

</body>
</html>
