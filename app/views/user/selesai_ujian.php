<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ujian Selesai</title>
  
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">

<div class="container" style="max-width: 650px;">
    <div class="card shadow-lg border-0">
        <div class="card-body text-center py-5">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem; animation: pulse 1s infinite alternate;"></i>
                    <style>
                    @keyframes pulse {
                    from { transform: scale(1); }
                    to { transform: scale(1.1); }
                    }
                    </style>
            <h3 class="mt-3">Selamat, Anda Telah Menyelesaikan Ujian!</h3>
            <p class="text-muted mb-4">Berikut adalah hasil nilai Anda:</p>

            <?php if (isset($score)): ?>
                <h1 class="display-1 fw-bold text-primary"><?= htmlspecialchars((string)$score) ?></h1>
            <?php else: ?>
                <p class="text-danger">Nilai belum tersedia.</p>
            <?php endif; ?>

            <!-- <a href="index.php?page=user_dashboard" class="btn btn-primary mt-4">
                <i class="bi bi-house-fill"></i> Kembali ke Dashboard
            </a> -->
            <p class="mt-3 text-muted">Anda akan diarahkan ke dashboard dalam <span id="countdown">10</span> detik...</p>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  let seconds = 10;
  const countdownEl = document.getElementById('countdown');
  const interval = setInterval(() => {
    seconds--;
    countdownEl.textContent = seconds;
    if (seconds <= 0) {
      clearInterval(interval);
      window.location.href = 'index.php?page=user_dashboard';
    }
  }, 1000);
</script>

</body>
</html>
