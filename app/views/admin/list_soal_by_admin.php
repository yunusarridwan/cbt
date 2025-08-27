<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Soal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<div class="container py-5">
  <!-- Header -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <a href="index.php?page=ruang_kelas_by_admin" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left-circle"></i> Dashboard
    </a>
    <h3 class="m-0"><i class="bi bi-card-list"></i> Daftar Soal</h3>
    <a href="index.php?page=tambah_soal_by_admin&token=<?= urlencode($_GET['token']) ?>" class="btn btn-primary">
      <i class="bi bi-plus-circle"></i> Tambah Soal
    </a>
  </div>

  <!-- Isi -->
  <?php if (empty($daftarSoal)): ?>
    <div class="alert alert-warning text-center">
      <i class="bi bi-exclamation-triangle"></i> Belum ada soal pada ruang kelas ini.
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark text-center">
          <tr>
            <th>No</th>
            <th>Soal</th>
            <th>Tipe</th>
            <th>Dibuat</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftarSoal as $soal): ?>
            <tr>
              <td class="text-center"><?= htmlspecialchars($soal['no_urut']) ?></td>
              <td><?= htmlspecialchars(strip_tags($soal['soal'])) ?></td>
              <td class="text-center"><?= htmlspecialchars($soal['tipe_soal']) ?></td>
              <td class="text-center"><?= htmlspecialchars($soal['created_at']) ?></td>
              <td class="text-center">
                <div class="dropdown dropend">
                  <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-three-dots-vertical"></i>
                  </button>
                  <ul class="dropdown-menu">
                    <?php if ($soal['tipe_soal'] === 'PG'): ?>
                      <!-- <li>
                        <button type="button" class="dropdown-item btn-edit-jawaban"
                          data-id="<?= $soal['id'] ?>"
                          data-jawaban="<?= $soal['jawaban_benar'] ?>">
                          <i class="bi bi-check2-circle"></i> Opsi Jawaban: <strong><?= strtoupper($soal['jawaban_benar']) ?></strong>
                        </button>
                      </li> -->
                    <?php endif; ?>
                    <li>
                      <button type="button" class="dropdown-item btn-edit-soal"
                      data-id="<?= $soal['id'] ?>"
                      data-soal="<?= htmlspecialchars($soal['soal'], ENT_QUOTES) ?>"
                      data-tipe="<?= $soal['tipe_soal'] ?>"
                      data-a="<?= htmlspecialchars($soal['opsi_a'] ?? '', ENT_QUOTES) ?>"
                      data-b="<?= htmlspecialchars($soal['opsi_b'] ?? '', ENT_QUOTES) ?>"
                      data-c="<?= htmlspecialchars($soal['opsi_c'] ?? '', ENT_QUOTES) ?>"
                      data-d="<?= htmlspecialchars($soal['opsi_d'] ?? '', ENT_QUOTES) ?>"
                      data-e="<?= htmlspecialchars($soal['opsi_e'] ?? '', ENT_QUOTES) ?>"
                      data-jawaban="<?= $soal['jawaban_benar'] ?? '' ?>">
                        <i class="bi bi-pencil-square"></i> Edit
                      </button>
                    </li>
                    <li>
                      <button type="button" class="dropdown-item text-danger btn-delete-soal"
                        data-id="<?= $soal['id'] ?>">
                        <i class="bi bi-trash"></i> Hapus
                      </button>
                    </li>
                  </ul>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <div class="d-flex justify-content-end mb-3">
  <div>
    <a href="template_soal.xlsx" class="btn btn-success me-2">
      <i class="bi bi-download"></i> Unduh Template
    </a>

    <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalUploadSoal">
      <i class="bi bi-upload"></i> Upload Soal
    </button>
  </div>
</div>
</div>


<!-- Modal: Edit Jawaban -->
<div class="modal fade" id="modalJawabanBenar" tabindex="-1" aria-labelledby="modalJawabanLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formJawabanBenar" class="modal-content" method="POST">
      <div class="modal-header">
        <h5 class="modal-title">Edit Jawaban Benar</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id_soal" id="id_soal">
        <div class="mb-3">
          <label for="jawaban_benar" class="form-label">Jawaban Benar</label>
          <select class="form-select" id="jawaban_benar" name="jawaban" required>
            <option value="">Pilih Jawaban</option>
            <option value="A">A</option>
            <option value="B">B</option>
            <option value="C">C</option>
            <option value="D">D</option>
            <option value="E">E</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Edit Soal (PG & Essay) -->
<div class="modal fade" id="modalEditSoal" tabindex="-1" aria-labelledby="modalEditSoalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formEditSoal" class="modal-content" method="POST" action="index.php?page=edit_soal">
      <div class="modal-header">
        <h5 class="modal-title">Edit Soal</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="tipe_soal" id="edit_tipe">

        <div class="mb-3">
          <label for="edit_soal" class="form-label">Soal</label>
          <textarea class="form-control" id="edit_soal" name="soal" rows="4" required><?= strip_tags($data['soal']) ?></textarea>
        </div>

        <!-- Hanya muncul jika tipe PG -->
        <div id="opsi_pg_section" style="display: none;">
          <div class="mb-2">
            <label class="form-label">Opsi A</label>
            <input type="text" class="form-control" name="opsi_a" id="edit_opsi_a">
          </div>
          <div class="mb-2">
            <label class="form-label">Opsi B</label>
            <input type="text" class="form-control" name="opsi_b" id="edit_opsi_b">
          </div>
          <div class="mb-2">
            <label class="form-label">Opsi C</label>
            <input type="text" class="form-control" name="opsi_c" id="edit_opsi_c">
          </div>
          <div class="mb-2">
            <label class="form-label">Opsi D</label>
            <input type="text" class="form-control" name="opsi_d" id="edit_opsi_d">
          </div>
          <div class="mb-3">
            <label class="form-label">Opsi E</label>
            <input type="text" class="form-control" name="opsi_e" id="edit_opsi_e">
          </div>
          <div class="mb-3">
            <label class="form-label">Jawaban Benar</label>
            <select class="form-select" name="jawaban_benar" id="edit_jawaban_benar">
              <option value="">Pilih Jawaban</option>
              <option value="A">A</option>
              <option value="B">B</option>
              <option value="C">C</option>
              <option value="D">D</option>
              <option value="E">E</option>
            </select>
          </div>
        </div>
      </div>

      <div id="modalEditSoalFooter" class="modal-footer">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Upload Soal -->
<div class="modal fade" id="modalUploadSoal" tabindex="-1" aria-labelledby="modalUploadLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form action="index.php?page=upload_soal_by_admin&token=<?= $_GET['token'] ?>" method="POST" enctype="multipart/form-data">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalUploadLabel">Upload Soal (Excel)</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="file_soal" class="form-label">Pilih file Excel</label>
            <input type="file" class="form-control" name="file_soal" id="file_soal" accept=".xlsx" required>
            <input type="hidden" name="token" value="<?= $_GET['token'] ?>">
          </div>
          <div class="alert alert-info">
            Gunakan template <strong>.xlsx</strong> sesuai format. <a href="template_soal.xlsx" target="_blank">Unduh di sini</a>.
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Upload</button>
        </div>
      </div>
    </form>
  </div>
</div>


<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  document.addEventListener("DOMContentLoaded", function () {
    // Hapus soal
    document.querySelectorAll(".btn-delete-soal").forEach(button => {
      button.addEventListener("click", function () {
        const id = this.dataset.id;
        if (confirm("Yakin ingin menghapus soal ini?")) {
          fetch("index.php?page=hapus_soal_by_admin", {
            method: "POST",
            headers: {
              "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "id=" + encodeURIComponent(id)
          })
          .then(res => res.json())
          .then(data => {
            alert(data.message);
            if (data.status === "success") location.reload();
          })
          .catch(err => alert("Terjadi kesalahan. Coba lagi."));
        }
      });
    });

    // Tampilkan modal jawaban benar
    document.querySelectorAll(".btn-edit-jawaban").forEach(button => {
      button.addEventListener("click", function () {
        document.getElementById("id_soal").value = this.dataset.id;
        document.getElementById("jawaban_benar").value = this.dataset.jawaban;
        const modal = new bootstrap.Modal(document.getElementById("modalJawabanBenar"));
        modal.show();
      });
    });

    // Submit jawaban benar
       // Submit jawaban benar
    document.getElementById("formJawabanBenar").addEventListener("submit", function (e) {
      e.preventDefault();
      const id = document.getElementById("id_soal").value;
      const jawaban = document.getElementById("jawaban_benar").value;

      fetch("index.php?page=update_jawaban_by_admin", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "id=" + encodeURIComponent(id) + "&jawaban=" + encodeURIComponent(jawaban)
      })
      .then(res => res.json())
      .then(data => {
        alert(data.message);
        if (data.status === "success") location.reload();
      })
      .catch(err => alert("Terjadi kesalahan saat mengirim data."));
    });


    // Tampilkan modal edit soal
    document.querySelectorAll(".btn-edit-soal").forEach(button => {
    button.addEventListener("click", function () {
      const tipe = this.dataset.tipe;

      // Set nilai umum
      document.getElementById("edit_id").value = this.dataset.id;
      document.getElementById("edit_soal").value = this.dataset.soal;
      document.getElementById("edit_tipe").value = tipe;

      // Jika PG, tampilkan opsi dan isi data
      if (tipe === 'PG') {
        document.getElementById("opsi_pg_section").style.display = 'block';
        document.getElementById("edit_opsi_a").value = this.dataset.a || '';
        document.getElementById("edit_opsi_b").value = this.dataset.b || '';
        document.getElementById("edit_opsi_c").value = this.dataset.c || '';
        document.getElementById("edit_opsi_d").value = this.dataset.d || '';
        document.getElementById("edit_opsi_e").value = this.dataset.e || '';
        document.getElementById("edit_jawaban_benar").value = this.dataset.jawaban || '';
      } else {
        // Jika Essay, sembunyikan opsi
        document.getElementById("opsi_pg_section").style.display = 'none';
      }

      const modal = new bootstrap.Modal(document.getElementById("modalEditSoal"));
      modal.show();
    });
  });


    // Submit edit soal
    document.getElementById("formEditSoal").addEventListener("submit", function (e) {
      e.preventDefault();
      const formData = new FormData(this);
      fetch("index.php?page=edit_soal", {
        method: "POST",
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        alert(data.message);
        if (data.status === "success") location.reload();
      })
      .catch(err => alert("Gagal menyimpan perubahan."));
    });
  });

  document.addEventListener('DOMContentLoaded', function () {
    const editButtons = document.querySelectorAll('.btn-edit-soal');

    editButtons.forEach(button => {
      button.addEventListener('click', function () {
        const id = this.dataset.id;
        const soal = this.dataset.soal;
        const tipe = this.dataset.tipe;
        const a = this.dataset.a || '';
        const b = this.dataset.b || '';
        const c = this.dataset.c || '';
        const d = this.dataset.d || '';
        const e = this.dataset.e || '';
        const jawaban = this.dataset.jawaban || '';

        function stripTags(html) {
        let div = document.createElement("div");
        div.innerHTML = html;
        return div.textContent || div.innerText || "";
      }

        document.getElementById('edit_id').value = id;
        document.getElementById('edit_soal').value = stripTags(soal);
        document.getElementById('edit_tipe').value = tipe;

        if (tipe === 'PG') {
          document.getElementById('opsi_pg_section').style.display = 'block';
          document.getElementById('edit_opsi_a').value = a;
          document.getElementById('edit_opsi_b').value = b;
          document.getElementById('edit_opsi_c').value = c;
          document.getElementById('edit_opsi_d').value = d;
          document.getElementById('edit_opsi_e').value = e;
          document.getElementById('edit_jawaban_benar').value = jawaban;
        } else {
          document.getElementById('opsi_pg_section').style.display = 'none';
        }

        const modal = new bootstrap.Modal(document.getElementById('modalEditSoal'));
        modal.show();
      });
    });
  });
  
</script>

</body>
</html>
