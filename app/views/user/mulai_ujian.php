<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ujian</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

</head>
<body>
  
<div class="container mt-5">
  <div class="card shadow">
    <div class="card-body">
      <h3 class="card-title"><i class="bi bi-journal-text"></i> Ujian Dimulai</h3>
      <?php if (!empty($akun_nonaktif)): ?>
        <div class="alert alert-danger mt-3">
          <strong>⚠️ Perhatian!</strong> Anda tidak dapat mengerjakan soal ujian, karena akun anda telah dinonaktifkan!
        </div>
        <a href="index.php?page=dashboard" class="btn btn-secondary mt-3">
          <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
        </a>
      <?php elseif (empty($soal)): ?>
        <div class="alert alert-warning mt-3">Belum ada soal untuk token ini.</div>
        <a href="index.php?page=dashboard" class="btn btn-secondary mt-3">
          <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
        </a>
      <?php else: ?>
        <form method="post" action="index.php?page=submit_ujian">
          <?php foreach ($soal as $index => $item): ?>
            <div class="mb-4">
              <label class="form-label"><strong>Soal <?= $index + 1 ?>:</strong> <?= htmlspecialchars($item['soal']) ?></label>
              <?php foreach (['a','b','c','d','e'] as $opt): 
                $opsi_text = htmlspecialchars($item['opsi_' . $opt]);
                if (!$opsi_text) continue;
              ?>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="jawaban[<?= $item['id'] ?>]" value="<?= strtoupper($opt) ?>" required>
                  <label class="form-check-label"><?= strtoupper($opt) ?>. <?= $opsi_text ?></label>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
          <div class="d-flex justify-content-between mt-4">
            <a href="index.php?page=dashboard" class="btn btn-secondary">
              <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
            </a>
            <button type="submit" class="btn btn-success">
              <i class="bi bi-check-circle"></i> Kumpulkan Jawaban
            </button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

</body>
</html>
