<?php
// Koneksi database
include_once dirname(__DIR__, 2) . '/config/database.php';
$mysqli = getConnection();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$result = $mysqli->query("SELECT * FROM data_guru");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_guru'])) {
    $nama = $_POST['nama'];
    $nip_id = $_POST['nip_id'];
    $pelajaran = $_POST['pelajaran'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Simpan ke tabel users
    $stmt1 = $mysqli->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'guru')");
    $stmt1->bind_param("ss", $username, $password);
    $stmt1->execute();

    // Ambil ID dari users yang baru dibuat
    $user_id = $stmt1->insert_id;

    // Simpan ke tabel data_guru
    $stmt2 = $mysqli->prepare("INSERT INTO data_guru (user_id, nama, nip_id, pelajaran) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("isss", $user_id, $nama, $nip_id, $pelajaran);
    $stmt2->execute();

    // Redirect supaya refresh tidak mengirim POST ulang (PRG pattern)
    header("Location: index.php?page=ruang_guru&success=1");
    exit;

}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Admin & Guru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<div class="container py-4">
    <h3 class="mb-4"><i class="bi bi-person-gear"></i> Ruang Kelola Data Guru</h3>

    <!-- NOTIFIKASI -->
    <?php if (isset($_GET['success'])): ?>
        <?php if ($_GET['success'] === '1'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Data guru berhasil ditambahkan.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['success'] === 'edit'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Data guru berhasil diperbarui.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['success'] === 'hapus'): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                Data guru berhasil dihapus.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- MAINCONTENT -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <div class="text-white fs-6 fw-semibold">
                <i class="bi bi-person-plus-fill"></i> Tambah Guru Baru
            </div>
            <a href="?page=admin_dashboard" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <div class="card-body">
            <form method="POST" action="index.php?page=ruang_guru">
                <input type="hidden" name="tambah_guru" value="1">

                <div class="mb-3">
                    <label for="nama" class="form-label">Nama Guru</label>
                    <input type="text" class="form-control" name="nama" id="nama" required>
                </div>

                <div class="mb-3">
                    <label for="nip_id" class="form-label">NIP / ID Guru</label>
                    <input type="text" class="form-control" name="nip_id" id="nip_id" required>
                </div>

                <div class="mb-3">
                    <label for="pelajaran" class="form-label">Mata Pelajaran</label>
                    <input type="text" class="form-control" name="pelajaran" id="pelajaran" required>
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" name="username" id="username" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" name="password" id="password" required>
                </div>

                <button type="submit" class="btn btn-success">
                    <i class="bi bi-plus-circle"></i> Tambah Guru
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-warning text-white d-flex justify-content-between align-items-center">
            <div class="text-dark fs-6 fw-semibold">
                <i class="bi bi-table"></i> Data Guru
            </div>
            <a href="?page=admin_dashboard" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        <div class="card-body p-0">
            <table class="table table-striped table-hover table-bordered m-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama Lengkap</th>
                        <th class="text-center">NIP / ID Guru</th>
                        <th class="text-center">Mata Pelajaran</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($row['nip_id']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($row['pelajaran']) ?></td>
                            <td class="text-center">
                                <a href="index.php?page=hapus_guru&id=<?= $row['id'] ?>" onclick="return confirm('Yakin ingin hapus?')" class="btn btn-sm btn-danger">
                                    <i class="bi bi-trash-fill"></i> Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($result->num_rows === 0): ?>
                        <tr><td colspan="4" class="text-center">Belum ada data guru.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Hapus parameter URL setelah alert tampil (tanpa reload)
    if (window.location.search.includes('success=')) {
        const url = new URL(window.location.href);
        url.searchParams.delete('success');
        window.history.replaceState({}, document.title, url);
    }

    // Auto-close notifikasi setelah 4 detik
    setTimeout(() => {
        const alert = document.querySelector('.alert');
        if (alert) alert.classList.remove('show');
    }, 4000);
</script>



</body>
</html>