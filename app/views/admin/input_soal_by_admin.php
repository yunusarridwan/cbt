<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Tambah Soal</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
  <style>
    .hidden { display: none; }
  </style>
</head>
<body>
  <div class="container py-4">
    <div class="card shadow">
      <div class="card-body">
        <h3 class="mb-4"><i class="bi bi-plus-square"></i> Tambah Soal</h3>

        <form method="POST" action="index.php?page=input_soal_by_admin" enctype="multipart/form-data" onsubmit="return validateForm()">
          <input type="hidden" name="token" value="<?= htmlspecialchars($_GET['token'] ?? $_SESSION['token'] ?? '') ?>">

          <!-- Soal -->
          <div class="mb-3">
            <label for="soal" class="form-label">Soal:</label>
            <textarea name="soal" id="soal" rows="10" class="form-control"></textarea>
          </div>

          <!-- Lampiran -->
          <div class="mb-3">
            <label for="lampiran_type" class="form-label">Lampiran:</label>
            <select name="lampiran_type" id="lampiran_type" class="form-select">
              <option value="none">Tanpa Lampiran</option>
              <option value="image">Gambar Soal</option>
              <option value="video">Link Video Soal</option>
            </select>
          </div>

          <div id="upload_gambar" class="mb-3 hidden">
            <label for="gambar_soal" class="form-label">Upload Gambar (max 5MB):</label>
            <input type="file" class="form-control" name="gambar_soal" accept="image/*" onchange="validateFileSize(this)">
          </div>

          <div id="link_video" class="mb-3 hidden">
            <label for="video_soal" class="form-label">Link Video:</label>
            <input type="url" name="video_soal" placeholder="https://youtube.com/..." class="form-control">
          </div>

          <!-- Tipe Soal -->
          <div class="mb-3">
            <label for="tipe_soal" class="form-label">Tipe Soal:</label>
            <select name="tipe_soal" id="tipe_soal" class="form-select">
              <option value="Essay">Essay</option>
              <option value="PG">Pilihan Ganda</option>
            </select>
          </div>

          <!-- Jawaban Benar -->
          <div id="jawaban_benar_container" class="mb-3 hidden">
            <label for="jawaban_benar" class="form-label">Jawaban Benar:</label>
            <select name="jawaban_benar" id="jawaban_benar" class="form-select">
              <option value="">-- Pilih Jawaban Benar --</option>
              <option value="A">Opsi A</option>
              <option value="B">Opsi B</option>
              <option value="C">Opsi C</option>
              <option value="D">Opsi D</option>
              <option value="E">Opsi E</option>
            </select>
          </div>

          <!-- Opsi PG -->
          <div id="pg_container" class="hidden mb-3">
            <div id="opsi_list">
              <div class="mb-3 opsi-container" data-opsi="A">
                <label class="form-label">Opsi A:</label>
                <input type="text" name="opsi[]" placeholder="Jawaban A" class="form-control mb-1">
                <input type="file" name="lampiran_opsi_a" accept="image/*" class="form-control" onchange="validateFileSize(this)">
              </div>
            </div>
            <button type="button" id="tambah_opsi" class="btn btn-outline-primary btn-sm mt-2">
              <i class="bi bi-plus-circle"></i> Tambah Opsi
            </button>
          </div>

          <!-- Tombol -->
          <div class="d-flex gap-2 mt-4">
            <button type="submit" name="aksi" value="tambah" class="btn btn-success">
              <i class="bi bi-check-circle"></i> Tambah Soal
            </button>

            </button>
            <a href="?page=ruang_kelas_by_admin" class="btn btn-secondary">
              <i class="bi bi-arrow-left-circle"></i> Kembali
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>

<script>
  document.addEventListener("DOMContentLoaded", () => {
    ClassicEditor.create(document.querySelector('#soal')).catch(console.error);

    const lampiranSelect = document.getElementById('lampiran_type');
    const uploadGambar = document.getElementById('upload_gambar');
    const linkVideo = document.getElementById('link_video');

    const tipeSoal = document.getElementById('tipe_soal');
    const pgContainer = document.getElementById('pg_container');
    const opsiList = document.getElementById('opsi_list');
    const tambahOpsiBtn = document.getElementById('tambah_opsi');
    const jawabanBenarContainer = document.getElementById('jawaban_benar_container');

    const huruf = ['A', 'B', 'C', 'D', 'E'];
    let opsiIndex = 1;

    const initialTipe = tipeSoal.value;
    if (initialTipe === 'PG') {
      pgContainer.classList.remove('hidden');
      jawabanBenarContainer.classList.remove('hidden');
    }

    // Toggle Lampiran
    lampiranSelect.addEventListener('change', () => {
      uploadGambar.classList.add('hidden');
      linkVideo.classList.add('hidden');

      if (lampiranSelect.value === 'image') {
        uploadGambar.classList.remove('hidden');
      } else if (lampiranSelect.value === 'video') {
        linkVideo.classList.remove('hidden');
      }
    });

    // Toggle PG Container
    tipeSoal.addEventListener('change', () => {
      const isPG = tipeSoal.value === 'PG';
      pgContainer.classList.toggle('hidden', !isPG);
      jawabanBenarContainer.classList.toggle('hidden', !isPG);
    });

    // Tambah Opsi
    tambahOpsiBtn.addEventListener('click', () => {
      if (opsiIndex >= huruf.length) return;

      const label = huruf[opsiIndex];
      const lower = label.toLowerCase();

      const div = document.createElement('div');
      div.classList.add('mb-3', 'opsi-container');
      div.setAttribute('data-opsi', label);

      div.innerHTML = `
        <label class="form-label">Opsi ${label}:</label>
        <input type="text" name="opsi[]" placeholder="Jawaban ${label}" class="form-control mb-1">
        <input type="file" name="lampiran_opsi_${lower}" accept="image/*" class="form-control" onchange="validateFileSize(this)">
      `;

      opsiList.appendChild(div);
      opsiIndex++;
    });
  });

  function validateFileSize(input) {
    if (input.files[0] && input.files[0].size > 5 * 1024 * 1024) {
      alert("Ukuran file melebihi 5MB!");
      input.value = "";
    }
  }

  function validateForm() {
    const soal = document.querySelector('#soal').value.trim();
    if (!soal) {
      alert('Soal tidak boleh kosong.');
      return false;
    }
    return true;
  }
  
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
