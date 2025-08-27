<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AdminController.php';

$conn = getConnection();
$adminController = new AdminController($conn);

// Hapus data jika ada permintaan via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_id'])) {
    $hapus_id = intval($_POST['hapus_id']);
    $adminController->hapusRuangUjian($hapus_id);
    header("Location: /cbt/public/index.php?page=daftar_rombel&status=deleted");
    exit;
}

// Simpan data ruang ujian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nama_kelas'])) {
    $kelas = $_POST['nama_kelas'];
    $mapel = $_POST['nama_mapel'];
    $kejuruan = $_POST['nama_kejuruan'];

    $result = $adminController->simpanRuangUjian($kelas, $mapel, $kejuruan);
    $message = $result ? "Data berhasil disimpan!" : "Data sudah ada atau gagal menyimpan.";

    if ($result) {
        header("Location: /cbt/public/index.php?page=daftar_rombel&status=success");
        exit;
    } else {
        $message = "Semua field harus diisi dengan benar.";
    }
}

if (isset($_GET['status'])) {
    if ($_GET['status'] === 'success') {
        $message = "Data berhasil disimpan!";
    } elseif ($_GET['status'] === 'deleted') {
        $message = "Data berhasil dihapus!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ruang Ujian - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light" style="height: 100vh;">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h4 class="card-title mt-2 mb-4 text-center">
                        <i class="bi bi-journal-plus me-2"></i>Input Rombel
                    </h4>

                    <?php if (!empty($message)) : ?>
                    <div id="alertBox" class="alert alert-info alert-dismissible fade show text-center" role="alert">
                        <?= htmlspecialchars($message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label for="nama_kelas" class="form-label text-secondary">Nama Kelas</label>
                            <input type="text" class="form-control" id="nama_kelas" name="nama_kelas" required
                                   pattern="^[A-Za-z0-9\s]+$" title="Hanya huruf, angka, dan spasi yang diperbolehkan" autofocus>
                        </div>

                        <div class="mb-3">
                            <label for="nama_mapel" class="form-label text-secondary">Nama Mata Pelajaran</label>
                            <input type="text" class="form-control" id="nama_mapel" name="nama_mapel" required
                                   pattern="^[A-Za-z0-9\s]+$" title="Hanya huruf, angka, dan spasi yang diperbolehkan">
                        </div>

                        <div class="mb-3">
                            <label for="nama_kejuruan" class="form-label text-secondary">Nama Kejuruan</label>
                            <input type="text" class="form-control mb-3" id="nama_kejuruan" name="nama_kejuruan" required
                                   pattern="^[A-Za-z0-9\s]+$" title="Hanya huruf, angka, dan spasi yang diperbolehkan">
                        </div>

                        <div class="d-grid d-flex justify-content-between gap-3 mb-2">
                            <a href="?page=admin_dashboard" class="btn btn-secondary w-100">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-save me-2"></i>Simpan
                            </button>
                        </div>
                    </form>

                    <hr class="my-4">

                    <h5 class="text-center mb-3"><i class="bi bi-list-task me-2"></i>Daftar Rombel Aktif</h5>
                    <table class="table table-bordered table-striped table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th>Kejuruan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT ru.id, k.nama_kelas, m.nama_mapel, j.nama_kejuruan
                                      FROM ruang_ujian ru
                                      JOIN kelas k ON ru.kelas_id = k.id
                                      JOIN mapel m ON ru.mapel_id = m.id
                                      JOIN kejuruan j ON ru.kejuruan_id = j.id
                                      ORDER BY ru.id DESC";
                            $result = $conn->query($query);
                            $no = 1;
                            while ($row = $result->fetch_assoc()) :
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['nama_kelas']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_mapel']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_kejuruan']) ?></td>
                                    <td class="text-center">
                                        <form method="POST" onsubmit="return confirm('Yakin ingin menghapus data ini?')" style="display:inline;">
                                            <input type="hidden" name="hapus_id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Auto-dismiss alert setelah 4 detik
    const alertBox = document.getElementById('alertBox');
    if (alertBox) {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alertBox);
            bsAlert.close();
        }, 4000);
    }
</script>

</body>
</html>
