<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Ruang Kelas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Modal & Dropdown Fix -->
    <style>
        .modal.show {
            display: flex !important;
            align-items: center;
            justify-content: center;
        }
        .modal-backdrop.show {
            z-index: 1040;
        }
        .modal-dialog {
            z-index: 1050;
        }
        body.modal-open {
            overflow: hidden;
        }
        .dropdown-menu {
            z-index: 2000 !important;
        }
    </style>
</head>
<body class="bg-light">

<div class="container py-5">
    <h2 class="mb-4 text-center">Daftar Ruang Kelas</h2>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'berhasil'): ?>
        <div id="successAlert" class="alert alert-success text-center fade show">Token berhasil diperbarui!</div>
    <?php endif; ?>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'tidak_ada_soal'): ?>
        <div class="alert alert-warning">Belum ada soal untuk token ini.</div>
    <?php endif; ?>


    <div class="table-responsive" style="overflow: visible;">
        <table class="table table-bordered table-hover align-middle bg-white">
            <thead class="table-primary text-center">
                <tr>
                    <th>No</th>
                    <th>Kelas</th>
                    <th>Mapel</th>
                    <th>Kejuruan</th>
                    <th>Token</th>
                    <th style="width: 50px;"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($ruangKelas)): 
                    $no = 1;
                    foreach ($ruangKelas as $row): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['nama_kelas']) ?></td>
                            <td><?= htmlspecialchars($row['nama_mapel']) ?></td>
                            <td><?= htmlspecialchars($row['nama_kejuruan']) ?></td>
                            <td class="text-center"><?= htmlspecialchars($row['token']) ?></td>
                            <td class="text-center">
                                <div class="dropend">
                                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="index.php?page=view_soal_by_token_from_admin&token=<?= $row['token'] ?>">
                                                <i class="bi bi-journal-text me-2"></i>Soal
                                            </a>
                                        </li>
                                        <!-- <li>
                                            <button type="button" 
                                                    class="dropdown-item" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editTokenModal"
                                                    data-id="<?= $row['id_ruang_kelas'] ?>"
                                                    data-token="<?= $row['token'] ?>">
                                                <i class="bi bi-pencil-square me-2"></i>Edit Token
                                            </button>
                                        </li> -->
                                        <li>
                                            <a class="dropdown-item text-danger" 
                                               href="index.php?page=hapus_ruang_kelas_by_admin&id=<?= $row['id_ruang_kelas'] ?>" 
                                               onclick="return confirm('Yakin ingin menghapus ruang kelas ini?')">
                                                <i class="bi bi-trash me-2"></i>Hapus
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">Belum ada data ruang kelas.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-grid d-md-flex justify-content-end gap-3 mt-4">
        <a href="?page=admin_dashboard" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <!-- <a href="?page=input_ruang_ujian_by_admin" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tambah Ruang Kelas
        </a> -->
    </div>
</div>

<!-- Modal Edit Token -->
<!-- <div class="modal fade" id="editTokenModal" tabindex="-1" aria-labelledby="editTokenModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" action="index.php?page=simpan_edit_token" method="POST">
            <div class="modal-header">
                <h5 class="modal-title" id="editTokenModalLabel">Edit Token Ujian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_ruang_kelas" id="modalRuangId">
                <div class="mb-3">
                    <label for="modalToken" class="form-label">Token</label>
                    <input type="text" name="token" id="modalToken" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div> -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Modal Data Binding -->
<script>
document.getElementById('editTokenModal').addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    const id = button.getAttribute('data-id');
    const token = button.getAttribute('data-token');

    document.getElementById('modalRuangId').value = id;
    document.getElementById('modalToken').value = token;
});

document.addEventListener('DOMContentLoaded', function () {
    const alertBox = document.getElementById('successAlert');
    if (alertBox) {
        setTimeout(() => {
            alertBox.classList.add('fade');
            setTimeout(() => alertBox.remove(), 500);
        }, 4000);

        const url = new URL(window.location);
        url.searchParams.delete('status');
        window.history.replaceState({}, document.title, url);
    }
});
</script>

</body>
</html>
