<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

$mysqli = getConnection();
if ($_SESSION['role'] != 'admin') exit;

$filter = "";
$params = [];

if (!empty($_GET['mapel_id'])) {
  $filter .= " AND r.mapel_id = ?";
  $params[] = $_GET['mapel_id'];
}
if (!empty($_GET['kelas_id'])) {
  $filter .= " AND r.kelas_id = ?";
  $params[] = $_GET['kelas_id'];
}
if (!empty($_GET['tanggal'])) {
  $filter .= " AND DATE(n.tanggal) = ?";
  $params[] = $_GET['tanggal'];
}

$stmt = $conn->prepare("SELECT n.*, u.username, r.mapel_id, r.kelas_id FROM nilai_siswa n
  JOIN users u ON n.user_id = u.id
  LEFT JOIN ruang_ujian r ON r.token = n.token
  WHERE 1=1 $filter ORDER BY n.tanggal DESC");
$stmt->execute($params);
$nilai = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Document</title>

  <!-- Tambahkan ini di <head> -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

</head>
<body>
  <div class="container mt-5">
  <div class="card shadow">
    <div class="card-body">
      <h3 class="card-title"><i class="bi bi-bar-chart-fill"></i> Data Nilai Ujian</h3>
      <form class="row row-cols-lg-auto g-3 align-items-center mb-4" method="get" action="">
        <input type="hidden" name="page" value="admin_nilai">
        <div class="col">
          <input type="date" name="tanggal" class="form-control" value="<?= $_GET['tanggal'] ?? '' ?>" placeholder="Tanggal">
        </div>
        <div class="col">
          <input type="text" name="mapel" class="form-control" value="<?= $_GET['mapel'] ?? '' ?>" placeholder="ID Mapel">
        </div>
        <div class="col">
          <input type="text" name="kelas" class="form-control" value="<?= $_GET['kelas'] ?? '' ?>" placeholder="ID Kelas">
        </div>
        <div class="col">
          <button type="submit" class="btn btn-outline-primary">
            <i class="bi bi-funnel"></i> Filter
          </button>
        </div>
      </form>

      <?php if (empty($data_nilai)): ?>
        <div class="alert alert-warning">Belum ada data nilai tersedia.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Nama Siswa</th>
                <th>Tanggal</th>
                <th>Mapel</th>
                <th>Kelas</th>
                <th>Nilai</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($data_nilai as $i => $nilai): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td><?= htmlspecialchars($nilai['username']) ?></td>
                  <td><?= $nilai['tanggal'] ?></td>
                  <td><?= $nilai['mapel_id'] ?></td>
                  <td><?= $nilai['kelas_id'] ?></td>
                  <td><span class="badge bg-success"><?= $nilai['nilai'] ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

</body>
</html>
