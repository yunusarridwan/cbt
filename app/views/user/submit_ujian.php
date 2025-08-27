<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

session_start();
$conn = getConnection();

$pesan = '';
$nilai = 0;
$total = 0;

if (!isset($_SESSION['user_id'])) {
  header("Location: index.php?page=login");
  exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['jawaban'])) {
  $jawaban = $_POST['jawaban'];

  // Cek apakah user sudah pernah mengerjakan
  $cek = $conn->prepare("SELECT COUNT(*) FROM jawaban_siswa WHERE user_id = ?");
  $cek->bind_param("i", $user_id);
  $cek->execute();
  $cek->bind_result($sudah_ujian);
  $cek->fetch();
  $cek->close();

  if ($sudah_ujian > 0) {
    $pesan = "Anda sudah menyelesaikan ujian sebelumnya.";
  } else {
    $insert = $conn->prepare("INSERT INTO jawaban_siswa (user_id, soal_id, jawaban) VALUES (?, ?, ?)");
    $cekJawaban = $conn->prepare("SELECT jawaban_benar FROM soal WHERE id = ?");

    foreach ($jawaban as $soal_id => $jawab) {
      $soal_id = (int)$soal_id;
      $jawab = strtoupper(trim($jawab));

      // Simpan jawaban siswa
      $insert->bind_param("iis", $user_id, $soal_id, $jawab);
      $insert->execute();

      // Ambil jawaban benar
      $cekJawaban->bind_param("i", $soal_id);
      $cekJawaban->execute();
      $cekJawaban->bind_result($jawaban_benar);
      if ($cekJawaban->fetch()) {
        if (strtoupper($jawaban_benar) === $jawab) {
          $nilai++;
        }
        $total++;
      }
      $cekJawaban->free_result();
    }

    $score = $total > 0 ? round(($nilai / $total) * 100) : 0;

    // Simpan nilai akhir
    $save = $conn->prepare("INSERT INTO nilai_siswa (user_id, total_benar, total_soal, nilai) VALUES (?, ?, ?, ?)");
    $save->bind_param("iiii", $user_id, $nilai, $total, $score);
    $save->execute();

    $pesan = "Jawaban berhasil disimpan. Nilai Anda: <strong>$score</strong>";
  }
} else {
  $pesan = "Tidak ada jawaban yang dikirim.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ujian Selesai</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">
  <div class="alert alert-info text-center shadow">
    <h4><i class="bi bi-check-circle-fill me-2"></i><?= $pesan ?></h4>
    <a href="index.php" class="btn btn-secondary mt-3">
      <i class="bi bi-house-door-fill me-1"></i> Kembali ke Beranda
    </a>
  </div>
</div>

</body>
</html>
