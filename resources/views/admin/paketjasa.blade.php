<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Manajemen Paket Jasa - Admin</title>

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

    .top-bar input,
    .top-bar select {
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

    .price {
      font-weight: bold;
      color: #16a34a;
    }

    .btn-edit {
      background: #f59e0b;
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
    <a href="manajemenArsitek.php">Manajemen Arsitek</a>
    <a href="portofolio.php">Portofolio</a>
    <a href="paketjasa.php" class="active">Paket Jasa</a>
    <a href="manajemenpemesanan.php">Pemesanan</a>
    <a href="manajemenpembayaran.php">Pembayaran</a>
    <a href="laporan.php">Laporan</a>
    <a href="#">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="main">
    <div class="container">
      <h2>Manajemen Paket Jasa</h2>

      <div class="top-bar">
        <input type="text" placeholder="Cari paket...">
        <button class="btn-primary">Tambah Paket</button>
      </div>

      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Nama Paket</th>
            <th>Arsitek</th>
            <th>Deskripsi</th>
            <th>Harga</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>1</td>
            <td>Paket Rumah Minimalis</td>
            <td>Budi Santoso</td>
            <td>Desain rumah 2 lantai lengkap</td>
            <td class="price">Rp 5.000.000</td>
            <td>
              <button class="btn-edit">Edit</button>
              <button class="btn-delete">Hapus</button>
            </td>
          </tr>
          <tr>
            <td>2</td>
            <td>Paket Interior 3D</td>
            <td>Dina Putri</td>
            <td>Desain interior full 3D</td>
            <td class="price">Rp 3.500.000</td>
            <td>
              <button class="btn-edit">Edit</button>
              <button class="btn-delete">Hapus</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

</body>
</html>
