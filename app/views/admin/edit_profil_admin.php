<?php
// Cegah akses langsung
if (!isset($data)) {
    die('Akses ditolak');
}

// Ambil data
$nama = htmlspecialchars($data['nama'] ?? '');
$username = htmlspecialchars($data['username'] ?? '');
$email = htmlspecialchars($data['email'] ?? '');
$logoPath = '../public/img/logo/logo_sekolah.png';
$logoUrl = file_exists($logoPath) ? $logoPath : 'https://via.placeholder.com/200x100?text=Logo+Sekolah';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">


  <title>Document</title>
</head>
<body>

  <h3 class="mb-4 pt-3 ms-3"><i class="bi bi-person-circle me-2"></i>Edit Profil Admin</h3>
<div class="container py-5" style="max-width: 650px;">
    
    <!-- Preview Image -->
    <div class="mb-3 text-center">
        <img id="logoPreview" src="img/logo/default.png" alt="Preview Logo" class="img-thumbnail" style="max-height: 150px;">
    </div>

    <!-- edit_profil_admin.php -->
    <form action="index.php?page=simpan_logo" method="POST" enctype="multipart/form-data">
        <div class="mb-3">
          <label for="logo" class="form-label">Pilih Logo:</label>
          <input class="form-control" type="file" id="logo" name="logo" accept="image/*" onchange="previewLogo(this)">
        </div>
        
        <div class="d-grid d-flex justify-content-between gap-3 mb-5">
          <a href="?page=admin_dashboard" class="btn btn-secondary w-100">
            <i class="bi bi-arrow-left"></i> Kembali
          </a>
          <button type="submit" class="btn btn-primary w-100"><i class="bi bi-upload"></i> Upload Logo</button>
        </div>

        <!-- Nama -->
        <div class="mb-3">
            <label for="nama" class="form-label">Nama Lengkap</label>
            <input type="text" class="form-control" id="nama" name="nama" value="<?= $nama ?>" required>
        </div>

        <!-- Username -->
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input type="text" class="form-control" id="username" name="username" value="<?= $username ?>" required>
        </div>

        <!-- Email -->
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= $email ?>" required>
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label for="password" class="form-label">Password Baru (opsional)</label>
            <input type="password" class="form-control" id="password" name="password">
        </div>

        <div class="mb-3">
            <label for="confirm_password" class="form-label">Konfirmasi Password</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password">
        </div>

        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
    </form>
</div>


<!-- ============================================================= -->

  </form>
<script>
function previewLogo(event) {
    const img = document.getElementById('logoPreview');
    img.src = URL.createObjectURL(event.target.files[0]);
}
</script>
</div>

<script>
    const input = document.getElementById('logo');
    const preview = document.getElementById('logoPreview');
    const modalPreview = document.getElementById('modalLogoPreview');

    input.addEventListener('change', function () {
        const [file] = this.files;
        if (file) {
            const reader = new FileReader();
            reader.onload = e => {
                preview.src = e.target.result;
                modalPreview.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
</script>


</body>
</html>