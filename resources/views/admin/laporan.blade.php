<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan - Admin</title>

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

    /* Filter */
    .filter {
      display: flex;
      gap: 10px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }

    .filter input,
    .filter select {
      padding: 8px 12px;
      border-radius: 6px;
      border: 1px solid #ccc;
    }

    .btn {
      background: #2563eb;
      color: white;
      border: none;
      padding: 8px 14px;
      border-radius: 6px;
      cursor: pointer;
    }

    /* Summary */
    .summary {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 15px;
      margin-bottom: 25px;
    }

    .card {
      background: #f8fafc;
      padding: 18px;
      border-radius: 10px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    }

    .card h3 {
      font-size: 14px;
      color: #6b7280;
    }

    .card p {
      font-size: 22px;
      font-weight: bold;
      margin-top: 5px;
    }

    .green { color: #16a34a; }
    .blue { color: #2563eb; }
    .orange { color: #f59e0b; }

    /* Table */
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

    .status.selesai { background: #10b981; }
    .status.pending { background: #f59e0b; }

    /* Export */
    .export {
      margin-top: 15px;
      text-align: right;
    }

    .btn-export {
      background: #16a34a;
      color: white;
      border: none;
      padding: 8px 14px;
      border-radius: 6px;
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
    <a href="manajemenpembayaran.php">Pembayaran</a>
    <a href="laporan.php">Laporan</a>
    <a href="#">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="main">
  <div class="container">
    <h2>Laporan Transaksi</h2>

    <!-- Filter -->
    <div class="filter">
      <input type="date">
      <input type="date">
      <select>
        <option>Semua Arsitek</option>
        <option>Budi Santoso</option>
        <option>Dina Putri</option>
      </select>
      <button class="btn">Tampilkan</button>
    </div>

    <!-- Summary -->
    <div class="summary">
      <div class="card">
        <h3>Total Transaksi</h3>
        <p class="blue">120</p>
      </div>
      <div class="card">
        <h3>Pendapatan</h3>
        <p class="green">Rp 250.000.000</p>
      </div>
      <div class="card">
        <h3>Pesanan Selesai</h3>
        <p class="green">98</p>
      </div>
      <div class="card">
        <h3>Pesanan Pending</h3>
        <p class="orange">22</p>
      </div>
    </div>

    <!-- Table -->
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>User</th>
          <th>Arsitek</th>
          <th>Paket</th>
          <th>Total</th>
          <th>Tanggal</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>#ORD001</td>
          <td>Sari Putri</td>
          <td>Dina Putri</td>
          <td>Paket Interior 3D</td>
          <td>Rp 3.500.000</td>
          <td>12-12-2025</td>
          <td><span class="status selesai">Selesai</span></td>
        </tr>
        <tr>
          <td>#ORD002</td>
          <td>Andi Wijaya</td>
          <td>Budi Santoso</td>
          <td>Paket Rumah Minimalis</td>
          <td>Rp 5.000.000</td>
          <td>11-12-2025</td>
          <td><span class="status pending">Pending</span></td>
        </tr>
      </tbody>
    </table>

    <!-- Export -->
    <div class="export">
      <button class="btn-export">Export PDF / Excel</button>
    </div>

  </div>
  </div>

</body>
</html>
