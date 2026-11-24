<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Admin - Teman Arsitek</title>

  <style>
    * {
      box-sizing: border-box;
      font-family: Arial, sans-serif;
      margin: 0;
      padding: 0;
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

    h2 {
      margin-bottom: 20px;
    }

    /* Cards */
    .cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .card {
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 6px 15px rgba(0,0,0,0.08);
    }

    .card h3 {
      font-size: 14px;
      color: #6b7280;
    }

    .card p {
      font-size: 28px;
      font-weight: bold;
      margin-top: 8px;
    }

    .blue p { color: #2563eb; }
    .green p { color: #16a34a; }
    .orange p { color: #f59e0b; }
    .red p { color: #dc2626; }

    /* Table */
    .table-box {
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 6px 15px rgba(0,0,0,0.08);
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

    .pending { background: #f59e0b; }
    .proses { background: #2563eb; }
    .selesai { background: #10b981; }

    .btn {
      background: #2563eb;
      color: white;
      border: none;
      padding: 6px 12px;
      border-radius: 6px;
      cursor: pointer;
    }

    .btn:hover {
      opacity: 0.9;
    }
  </style>
</head>

<body>

  <!-- Sidebar -->
  <div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="manajemenuser.php">Manajemen User</a>
    <a href="manajemenArsitek.php">Manajemen Arsitek</a>
    <a href="portofolio.php">Portofolio</a>
    <a href="paketjasa.php">Paket Jasa</a>
    <a href="manajemenpemesanan.php">Pemesanan</a>
    <a href="manajemenpembayaran.php">Pembayaran</a>
    <a href="laporan.php">Laporan</a>
    <a href="#">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="main">
    <h2>Dashboard Admin</h2>

    <!-- Cards -->
    <div class="cards">
      <div class="card blue">
        <h3>Total User</h3>
        <p>320</p>
      </div>
      <div class="card green">
        <h3>Total Arsitek</h3>
        <p>45</p>
      </div>
      <div class="card orange">
        <h3>Total Pemesanan</h3>
        <p>180</p>
      </div>
      <div class="card red">
        <h3>Pemesanan Pending</h3>
        <p>12</p>
      </div>
    </div>

    <!-- Table -->
    <div class="table-box">
      <h3>Transaksi Terbaru</h3>
      <br>

      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>User</th>
            <th>Arsitek</th>
            <th>Paket</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>#ORD101</td>
            <td>Sari Putri</td>
            <td>Dina Putri</td>
            <td>Paket Interior 3D</td>
            <td><span class="status pending">Pending</span></td>
            <td><button class="btn">Detail</button></td>
          </tr>
          <tr>
            <td>#ORD100</td>
            <td>Andi Wijaya</td>
            <td>Budi Santoso</td>
            <td>Paket Rumah Minimalis</td>
            <td><span class="status selesai">Selesai</span></td>
            <td><button class="btn">Detail</button></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

</body>
</html>
