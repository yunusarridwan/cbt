<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Ujian</title>

  <!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

</head>
<body>
<!-- views/user/token.php -->

<div class="d-flex justify-content-center align-items-center min-vh-100 bg-light">
    <div class="w-100" style="max-width: 500px;">

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show mt-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-lg rounded-4">
            <div class="card-body">
                <h3 class="card-title text-center m-4">
                    <i class="bi bi-key-fill me-2 text-primary"></i>Masukkan Kode Ujian
                </h3>

                <?php if (isset($_SESSION['token_error'])): ?>
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-circle me-2"></i>
                        <?= $_SESSION['token_error']; unset($_SESSION['token_error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="index.php?page=submit_token">
                    <div class="m-3">
                        <label for="token" class="form-label fs-sm text-secondary">Token Ujian</label>
                        <input type="text" name="token" id="token" class="form-control form-control-lg" required placeholder="">
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg m-3 mt-2">
                            <i class="bi bi-arrow-right-circle me-2"></i>Kirim Token
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>


<!-- Bootstrap JS (opsional untuk alert dismissible) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>