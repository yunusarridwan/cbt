<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Login Peserta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
        }

        .btn,
        a {
            transition: none !important;
        }

        .btn a:hover{
            backgroun-color: #e9ecef !important;
        }
    </style>
</head>
<body>
<div class="container d-flex align-items-center justify-content-center flex-column">
    <div class="card login-card shadow-sm mb-5 mt-5">
        <div class="card-body p-4">
            <h4 class="card-title text-center mb-4"><i class="bi bi-person-circle"></i> Login Siswa</h4>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>?page=login-post" method="POST" novalidate>
                <div class="mb-3">
                    <label for="no_peserta" class="form-label text-secondary fs-sm">Your register number</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-card-text"></i></span>
                        <input
                            type="text"
                            class="form-control"
                            id="no_peserta"
                            name="no_peserta"
                            required
                            placeholder="Masukkan Nomor Peserta"
                            autocomplete="no_peserta"
                            autofocus
                        />
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label text-secondary fs-sm">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            required
                            placeholder="Masukkan Password"
                            autocomplete="current-password"
                        />
                        <span class="input-group-text" id="togglePassword" style="cursor: pointer;">
                            <i class="bi bi-eye-slash" id="eyeIcon"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn btn-outline-light text-dark w-100 mt-3" style="border: 1px solid #ced4da; border-radius: 50px;">
                    <i class="bi bi-box-arrow-in-right"></i> Login
                </button>
                <!-- Google Login -->
                <!-- <a href="index.php?page=login-google" class="btn btn-outline-light text-dark w-100 mt-3 d-flex align-items-center justify-content-center" style="border: 1px solid #ced4da; border-radius: 50px;">
                    <img src="assets/img/google-ico.png" alt="Google" width="20" class="me-2" style="border-radius: 100%;">
                    Continue with Google
                </a> -->
            </form>

            <!-- <div class="text-center mt-3">
                <small>Don't have an account? <a href="" style="text-decoration: none;">Sign up</a></small>
            </div> -->
        </div>
    </div>
    <!-- <small class="mt-3 text-secondary"><a href="#" class="mt-3 text-secondary fs-sm" style="text-decoration: none;">Terms of Use </a>| <a href="#" class="mt-3 text-secondary fs-sm" style="text-decoration: none;">Privacy Policy</a></small> -->
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        eyeIcon.classList.toggle('bi-eye');
        eyeIcon.classList.toggle('bi-eye-slash');
    });
</script>

</body>
</html>
