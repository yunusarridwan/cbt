<?php
// Pastikan kejuruan memiliki nilai default 'Belum Memilih'
$kejuruanList = [];
$statusList = [];

foreach ($siswaList as $siswa) {
    $kj = !empty($siswa['kejuruan']) ? $siswa['kejuruan'] : 'Belum Memilih';
    $siswa['kejuruan'] = $kj;

    if (!in_array($kj, $kejuruanList)) {
        $kejuruanList[] = $kj;
    }

    // Ambil daftar status unik dari kolom status_active
    $status = strtolower($siswa['status_active']);
    if (!in_array($status, $statusList)) {
        $statusList[] = $status;
    }
}
sort($kejuruanList);
sort($statusList);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Peserta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Daftar Peserta</h2>
        </div>

        <?php if (!empty($_GET['success']) && $_GET['success'] == 'update'): ?>
            <div class="alert alert-success">Data peserta berhasil diperbarui.</div>
        <?php endif; ?>

        <!-- Filter -->
        <div class="row mb-4 g-2">
            <div class="col-md-3">
                <label class="form-label">Nama Lengkap</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-funnel"></i></span>
                    <input type="text" id="filterNama" class="form-control" placeholder="Cari nama...">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">NISN</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-funnel"></i></span>
                    <input type="text" id="filterNISN" class="form-control" placeholder="Cari NISN...">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Kejuruan</label>
                <select id="filterKejuruan" class="form-select">
                    <option value="">-- Semua Kejuruan --</option>
                    <?php foreach ($kejuruanList as $kejuruan): ?>
                        <option value="<?= htmlspecialchars($kejuruan) ?>"><?= htmlspecialchars($kejuruan) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select id="filterStatus" class="form-select">
                    <option value="">-- Semua Status --</option>
                    <?php foreach ($statusList as $status): ?>
                        <option value="<?= $status ?>"><?= ucfirst($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle" id="pesertaTable">
                <thead class="table-primary text-center">
                    <tr>
                        <th>No</th>
                        <th>Nama Lengkap</th>
                        <th>NISN</th>
                        <th>Kejuruan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($siswaList)): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($siswaList as $siswa): ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td class="nama"><?= htmlspecialchars($siswa['nama_lengkap'] ?? 'Belum mengisi data') ?></td>
                                <td class="nisn"><?= htmlspecialchars($siswa['nisn'] ?? 'Belum mengisi data') ?></td>
                                <td class="kejuruan"><?= htmlspecialchars($siswa['kejuruan'] ?? 'Belum Memilih') ?></td>
                                <td class="text-center status">
                                    <?php if ($siswa['status_active'] === 'activated'): ?>
                                        <span class="badge bg-success">Activated</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Deactivated</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <a href="index.php?page=toggle_status&id=<?= $siswa['id'] ?>"
                                       class="btn btn-sm <?= $siswa['status_active'] === 'activated' ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                        <?= $siswa['status_active'] === 'activated' ? 'Deactivate' : 'Activate' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">Belum ada data peserta.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-right align-items-center mb-4">
            <a href="?page=admin_dashboard" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

    </div>

    <script>
        const filterNama = document.getElementById('filterNama');
        const filterNISN = document.getElementById('filterNISN');
        const filterKejuruan = document.getElementById('filterKejuruan');
        const filterStatus = document.getElementById('filterStatus');
        const rows = document.querySelectorAll('#pesertaTable tbody tr');

        function applyFilter() {
            const namaValue = filterNama.value.toLowerCase();
            const nisnValue = filterNISN.value.toLowerCase();
            const kejuruanValue = filterKejuruan.value.toLowerCase();
            const statusValue = filterStatus.value.toLowerCase();

            rows.forEach(row => {
                const nama = row.querySelector('.nama').textContent.toLowerCase();
                const nisn = row.querySelector('.nisn').textContent.toLowerCase();
                const kejuruan = row.querySelector('.kejuruan').textContent.toLowerCase();
                const statusSpan = row.querySelector('.status span');
                const status = statusSpan ? statusSpan.textContent.toLowerCase() : '';

                const matchNama = nama.includes(namaValue);
                const matchNISN = nisn.includes(nisnValue);
                const matchKejuruan = !kejuruanValue || kejuruan === kejuruanValue;
                const matchStatus = !statusValue || status.includes(statusValue);

                row.style.display = (matchNama && matchNISN && matchKejuruan && matchStatus) ? '' : 'none';
            });
        }

        filterNama.addEventListener('input', applyFilter);
        filterNISN.addEventListener('input', applyFilter);
        filterKejuruan.addEventListener('change', applyFilter);
        filterStatus.addEventListener('change', applyFilter);
    </script>
</body>
</html>
