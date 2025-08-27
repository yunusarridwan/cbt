<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

$mysqli = getConnection();

// Ambil data jumlah user dan guru
$totalUsers = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$totalGuru  = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE role = 'guru'")->fetch_assoc()['count'];

// Ambil data profil sekolah
$profil = $mysqli->query("SELECT nama_sekolah, logo_path FROM profil_sekolah LIMIT 1")->fetch_assoc();

$namaSekolah = htmlspecialchars($profil['nama_sekolah'] ?? 'Nama Sekolah');

// ======================================================
// Path absolut ke folder logo
$logoDir = __DIR__ . '/../../public/img/logo/';
$logoUrl = '/cbt/app/public/img/logo/'; // URL yang bisa diakses browser

$logoFile = null;
$allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
$files = glob($logoDir . '*.{jpg,jpeg,png,webp}', GLOB_BRACE);

if (!empty($files)) {
    usort($files, fn($a, $b) => filemtime($b) - filemtime($a)); // ambil yang terbaru
    $latest = basename($files[0]);
    $logoFile = $logoUrl . $latest . '?v=' . filemtime($files[0]);
}

foreach ($allowedExt as $ext) {
    $filePath = $logoDir . 'logo_sekolah.' . $ext;
    if (file_exists($filePath)) {
        $logoFile = $logoUrl . 'logo_sekolah.' . $ext . '?v=' . filemtime($filePath); // untuk bust cache
        break;
    }
}

if (!$logoFile) {
    // fallback placeholder jika belum upload
    $logoFile = 'https://via.placeholder.com/200x100?text=Logo+Sekolah';
}

?>



<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
    }
    .sidebar {
      width: 250px;
      background-color: #fff;
    }
    .sidebar .nav-link {
      color: #333;
    }
    .sidebar .nav-link:hover {
      background-color: #e2e6ea;
    }
    @media (max-width: 768px) {
      .sidebar {
        display: none;
      }
    }
  </style>
</head>
<body class="d-flex flex-column min-vh-100">

<!-- Navbar (mobile) -->
<nav class="navbar navbar-expand-lg navbar-light bg-light d-md-none">
  <div class="container-fluid">
    <img src="<?= $logoFile ?>" alt="Logo Sekolah" class="img-fluid" width="50" height="50">
    <span class="navbar-brand mb-0 h5"><?= $namaSekolah ?></span>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mobileSidebar">
      <span class="navbar-toggler-icon"></span>
    </button>
  </div>
</nav>

<!-- Sidebar (mobile menu) -->
<div class="collapse d-md-none bg-light" id="mobileSidebar">
  <ul class="nav flex-column p-3">
    <li class="nav-item"><a href="?page=edit_profil_admin" class="nav-link"><i class="bi bi-person-circle"></i> Edit Profil</a></li>
      <li class="nav-item"><a href="?page=ruang_guru" class="nav-link"><i class="bi bi-people"></i> Ruang Guru</a></li>
      <li class="nav-item"><a href="?page=daftar_rombel" class="nav-link"><i class="bi bi-file-earmark-text"></i> Daftar Rombel</a></li>
      <li class="nav-item"><a href="?page=daftar_peserta" class="nav-link"><i class="bi bi-folder"></i> Daftar Peserta</a></li>
      <li class="nav-item"><a href="?page=input_ruang_ujian" class="nav-link"><i class="bi bi-pencil-square"></i> Input Quiz</a></li>
      <li class="nav-item"><a href="?page=ruang_kelas" class="nav-link"><i class="bi bi-journal-text"></i> Daftar Quiz</a></li>
      <li class="nav-item"><a href="index.php?page=admin_login" class="nav-link"><i class="bi bi-box-arrow-left"></i> Logout</a></li>
  </ul>
</div>

<div class="d-flex flex-grow-1">
  <!-- Sidebar (desktop) -->
  <div class="sidebar d-none d-md-block p-3 border-end">
    <div class="text-center mb-4">
      <img src="<?= $logoFile ?>" alt="Logo Sekolah" class="img-fluid" style="max-height: 100px;">
      <h6 class="mt-2"><?= $namaSekolah ?></h6>
    </div>
    <ul class="nav flex-column">
      <li class="nav-item"><a href="?page=edit_profil_admin" class="nav-link"><i class="bi bi-person-circle"></i> Edit Profil</a></li>
      <li class="nav-item"><a href="?page=ruang_guru" class="nav-link"><i class="bi bi-people"></i> Ruang Guru</a></li>
      <li class="nav-item"><a href="?page=daftar_rombel" class="nav-link"><i class="bi bi-file-earmark-text"></i> Daftar Rombel</a></li>
      <li class="nav-item"><a href="?page=daftar_peserta" class="nav-link"><i class="bi bi-folder"></i> Daftar Peserta</a></li>
      <li class="nav-item"><a href="?page=input_ruang_ujian_by_admin" class="nav-link"><i class="bi bi-pencil-square"></i> Input Quiz</a></li>
      <li class="nav-item"><a href="?page=ruang_kelas_by_admin" class="nav-link"><i class="bi bi-journal-text"></i> Daftar Quiz</a></li>
      <li class="nav-item"><a href="index.php?page=admin_login" class="nav-link"><i class="bi bi-box-arrow-left"></i> Logout</a></li>
    </ul>
  </div>

  <!-- Main content -->
  <main class="flex-grow-1 p-4">
    <h4 class="mb-4">Dashboard Admin</h4>
    <div class="row">
      <div class="col-md-6 mb-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <h5 class="card-title">Total User</h5>
            <p class="card-text fs-3 fw-bold text-primary"><?= $totalUsers; ?></p>
          </div>
        </div>
      </div>
      <div class="col-md-6 mb-3">
        <div class="card shadow-sm">
          <div class="card-body">
            <h5 class="card-title">Total Guru</h5>
            <p class="card-text fs-3 fw-bold text-success"><?= $totalGuru; ?></p>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Footer -->
<footer class="bg-dark text-white text-center py-3 mt-auto">
  &copy; <?= date('Y'); ?> <?= $namaSekolah ?>. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
