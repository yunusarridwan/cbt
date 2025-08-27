<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

$mysqli = getConnection();

// Data statistik
$totalUsers = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'] ?? 0;
$totalGuru  = $mysqli->query("SELECT COUNT(*) as count FROM users WHERE role = 'guru'")->fetch_assoc()['count'] ?? 0;

// Data profil sekolah
$profilSekolah = $mysqli->query("SELECT nama_sekolah, logo_path FROM profil_sekolah LIMIT 1")->fetch_assoc();
$namaSekolah = htmlspecialchars($profilSekolah['nama_sekolah'] ?? 'Nama Sekolah');

// Data nama guru (sebagai user login)
$emailLogin = $_SESSION['user_email'] ?? '';

$profilGuru = $mysqli->prepare("
    SELECT siswa.nama_lengkap 
    FROM siswa 
    JOIN users ON siswa.user_id = users.id 
    WHERE users.email = ?
");
$profilGuru->bind_param("s", $emailLogin);
$profilGuru->execute();
$result = $profilGuru->get_result();
$dataGuru = $result->fetch_assoc();
$namaLengkap = htmlspecialchars($dataGuru['nama_lengkap'] ?? 'Guru');

// Logo sekolah
$logoDir = __DIR__ . '/../../public/img/logo/';
$logoUrl = '/cbt/app/public/img/logo/';
$logoFile = null;

$allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
foreach ($allowedExt as $ext) {
    $file = $logoDir . 'logo_sekolah.' . $ext;
    if (file_exists($file)) {
        $logoFile = $logoUrl . 'logo_sekolah.' . $ext . '?v=' . filemtime($file);
        break;
    }
}
if (!$logoFile) {
    $logoFile = 'https://via.placeholder.com/200x100?text=Logo+Sekolah';
}

// Pengumuman terbaru
$pengumumanList = [];
$result = $mysqli->query("SELECT isi, tanggal FROM pengumuman ORDER BY tanggal DESC LIMIT 6");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $pengumumanList[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Siswa - <?= $namaSekolah ?></title>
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
      background-color: #ffffff;
      min-height: 100vh;
    }
    .sidebar .nav-link {
      color: #495057;
    }
    .sidebar .nav-link:hover {
      background-color: #e9ecef;
      border-radius: 0.375rem;
    }
    @media (max-width: 768px) {
      .sidebar {
        display: none;
      }
    }
  </style>
</head>
<body class="d-flex flex-column min-vh-100">

<div class="container-fluid px-0">
  <!-- Navbar (Mobile) -->
  <nav class="navbar navbar-expand-lg navbar-light bg-secondary d-md-none">
    <div class="container-fluid">
      <img src="<?= $logoFile ?>" alt="Logo Sekolah" class="img-fluid" width="50" height="50">
      <span class="navbar-brand mb-0 h5 text-white"><?= $namaSekolah ?></span>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mobileSidebar">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>
  </nav>

  <!-- Sidebar (Mobile) -->
  <div class="collapse d-md-none bg-light" id="mobileSidebar">
    <ul class="nav flex-column p-3">
        <li class="nav-item"><a href="?page=token" class="nav-link"><i class="bi bi-file-earmark-text me-2"></i> Ruang Ujian</a></li>
        <li class="nav-item"><a href="index.php?page=logout" class="nav-link text-danger"><i class="bi bi-box-arrow-left me-2"></i> Logout</a></li>
    </ul>
  </div>

  <div class="d-flex">
    <!-- Sidebar (Desktop) -->
    <aside class="sidebar shadow-sm d-none d-md-block p-3 border-end">
      <div class="text-center mb-4">
         <img src="<?= $logoFile ?>" alt="Logo Sekolah" class="img-fluid" style="max-height: 100px;">
        <h6 class="mt-2 fw-bold"><?= $namaSekolah ?></h6>
      </div>
      <ul class="nav flex-column">
        <li class="nav-item"><a href="?page=token" class="nav-link"><i class="bi bi-file-earmark-text me-2"></i> Ruang Ujian</a></li>
        <li class="nav-item"><a href="index.php?page=logout" class="nav-link text-danger"><i class="bi bi-box-arrow-left me-2"></i> Logout</a></li>
      </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-grow-1 p-4 min-vh-100">
      <h2>Selamat datang, <?= htmlspecialchars($siswa['nama_lengkap']) ?></h2>
      <hr class="mb-4">
      <div class="container">
        <h4 class="mb-4 fw-semibold"><i class="bi bi-speedometer2 me-2 fw-semibold"></i> Dashboard Siswa</h4>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-primary">
              <div class="card-body text-white">
                <h5 class="card-title d-flex align-items-center">
                  <i class="bi bi-person-badge-fill me-2"></i>Jumlah Guru
                </h5>
                <p class="fs-3 fw-bold"><?= $totalGuru; ?></p>
              </div>
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-warning">
              <div class="card-body">
                <h5 class="card-title d-flex align-items-center text-dark">
                  <i class="bi bi-people-fill me-2"></i>Jumlah Siswa
                </h5>
                <p class="fs-3 fw-bold text-dark"><?= $totalUsers; ?></p>
              </div>
            </div>
          </div>

          <!-- Pengumuman -->
          <div class="col-12 mt-5">
            <h5 class="mb-3"><i class="bi bi-megaphone-fill me-2 fw-bold"></i> Pengumuman Terbaru</h5>
            <?php if (!empty($pengumumanList)) : ?>
              <div class="row row-cols-1 row-cols-md-2 g-3">
                <?php foreach ($pengumumanList as $pengumuman) : ?>
                  <div class="col">
                    <div class="card border-0 shadow-sm">
                      <div class="card-body bg-white rounded">
                        <h6 class="card-subtitle mb-2 text-muted">
                          <i class="bi bi-calendar-event me-1"></i>
                          <?= date('d M Y', strtotime($pengumuman['tanggal'])) ?>
                        </h6>
                        <p class="card-text">
                          <i class="bi bi-chat-left-text me-2 text-primary"></i>
                          <?= nl2br(htmlspecialchars($pengumuman['isi'])) ?>
                        </p>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else : ?>
              <div class="alert alert-info d-flex align-items-center mt-4">
                <i class="bi bi-info-circle-fill me-2"></i>
                Belum ada pengumuman yang tersedia.
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <!-- Footer -->
      <footer class="bg-light text-dark text-center py-3 mt-auto mt-5">
        &copy; <?= date('Y'); ?> <?= $namaSekolah ?>. All rights reserved.
      </footer>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
