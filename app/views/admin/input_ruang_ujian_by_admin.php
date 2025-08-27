<?php
include_once dirname(__DIR__, 2) . '/config/database.php';
include_once dirname(__DIR__, 2) . '/controllers/GuruController.php';

// Generate token otomatis 4 huruf
$token = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4));

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Ruang Ujian</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="mb-4 text-center"><i class="bi bi-journal-plus me-2"></i> Input Ruang Ujian</h4>

                    <?php if (!empty($message)) : ?>
                        <div class="alert alert-info text-center"><?= htmlspecialchars($message) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label for="kelas_id" class="form-label">Pilih Kelas</label>
                            <?php
                                $kelasUnik = [];
                                foreach ($kelas as $k) {
                                    if (!isset($kelasUnik[$k['nama_kelas']])) {
                                        $kelasUnik[$k['nama_kelas']] = $k['id'];
                                    }
                                }
                            ?>
                            <select name="kelas_id" id="kelas_id" class="form-select" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelasUnik as $nama => $id): ?>
                                    <option value="<?= $id ?>"><?= htmlspecialchars($nama) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="mapel_id" class="form-label">Pilih Mata Pelajaran</label>
                            <?php
                                $mapelUnik = [];
                                foreach ($mapel as $m) {
                                    if (!isset($mapelUnik[$m['nama_mapel']])) {
                                        $mapelUnik[$m['nama_mapel']] = $m['id'];
                                    }
                                }
                            ?>
                            <select name="mapel_id" id="mapel_id" class="form-select" required>
                                <option value="">-- Pilih Mapel --</option>
                                <?php foreach ($mapelUnik as $nama => $id): ?>
                                    <option value="<?= $id ?>"><?= htmlspecialchars($nama) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="kejuruan_id" class="form-label">Pilih Kejuruan</label>
                            <?php
                                $kejuruanUnik = [];
                                foreach ($kejuruan as $j) {
                                    if (!isset($kejuruanUnik[$j['nama_kejuruan']])) {
                                        $kejuruanUnik[$j['nama_kejuruan']] = $j['id'];
                                    }
                                }
                            ?>
                            <select name="kejuruan_id" id="kejuruan_id" class="form-select" required>
                                <option value="">-- Pilih Kejuruan --</option>
                                <?php foreach ($kejuruanUnik as $nama => $id): ?>
                                    <option value="<?= $id ?>"><?= htmlspecialchars($nama) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="token" class="form-label">Token Ujian</label>
                            <input type="text" name="token" id="token" class="form-control" 
                                   value="<?= $token ?>" readonly>
                        </div>

                        <div class="d-grid d-md-flex justify-content-between gap-3">
                            <a href="?page=admin_dashboard" class="btn btn-secondary w-100">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-save"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
