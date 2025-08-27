<?php
require_once __DIR__ . '/../models/AuthModel.php';
use Google\Client;
use Google\Service\Oauth2;

class AuthController {
    private $db;
    private $authModel;

    public function __construct($mysqli) {
        $this->db = $mysqli;
        $this->authModel = new AuthModel($mysqli);
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    // ======== VIEW LOGIN ========
    public function login()
    {
        require_once __DIR__ . '/../views/auth/login_user.php';
    }

    public function adminLogin()
    {
        require_once __DIR__ . '/../views/auth/login_admin.php';
    }

    public function guruLogin()
    {
        require_once __DIR__ . '/../views/auth/login_guru.php';
    }

    // ======== POST LOGIN ========
    public function loginPost() {
    $identifier = trim($_POST['no_peserta'] ?? $_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $_SESSION['error'] = 'Username/No Peserta dan password wajib diisi.';
        header('Location: index.php?page=login');
        exit;
    }

    $user = null;

    // Cek dari form mana login berasal
    if (isset($_POST['no_peserta']) && $_POST['no_peserta'] !== '') {
        // Login siswa (role user) menggunakan no_peserta
        $user = $this->authModel->getUserByNoPeserta($identifier);
        if ($user && $user['role'] !== 'user') {
            $user = null; // Jika bukan role user, anggap tidak valid
        }
    } elseif (isset($_POST['username']) && $_POST['username'] !== '') {
        // Login admin/guru menggunakan username
        $user = $this->authModel->getUserByUsername($identifier);
        if ($user && $user['role'] === 'user') {
            $user = null; // Jika role user, anggap tidak valid untuk login username
        }
    }

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];

        // Arahkan ke halaman sesuai role
        if ($user['role'] === 'admin') {
            header('Location: index.php?page=admin_dashboard');
        } elseif ($user['role'] === 'guru') {
            header('Location: index.php?page=guru_dashboard');
        } else {
            header('Location: index.php?page=user_dashboard');
        }
        exit;
    } else {
        $_SESSION['error'] = 'Username/No Peserta atau password salah.';
        header('Location: index.php?page=login');
        exit;
    }
}


    public function logout() {
        $role = $_SESSION['role'] ?? null;

        $_SESSION = [];
        session_unset();
        session_destroy();

        switch ($role) {
            case 'admin':
                header('Location: index.php?page=admin_login');
                break;
            case 'guru':
                header('Location: index.php?page=guru_login');
                break;
            case 'user':
                header('Location: index.php?page=login');
                break;
            default:
                header('Location: index.php?page=login');
                break;
        }
        exit;
    }

    // ======== GOOGLE LOGIN ========
    public function googleLogin() {
        $client = new Client();
        $client->setClientId(GOOGLE_CLIENT_ID);
        $client->setClientSecret(GOOGLE_CLIENT_SECRET);
        $client->setRedirectUri(GOOGLE_REDIRECT_URI);
        $client->addScope("email");
        $client->addScope("profile");

        $authUrl = $client->createAuthUrl();
        header('Location: ' . filter_var($authUrl, FILTER_SANITIZE_URL));
        exit;
    }

    public function googleCallback() {
        $client = new Client();
        $client->setClientId(GOOGLE_CLIENT_ID);
        $client->setClientSecret(GOOGLE_CLIENT_SECRET);
        $client->setRedirectUri(GOOGLE_REDIRECT_URI);

        $token = $client->fetchAccessTokenWithAuthCode($_GET['code'] ?? '');
        if (isset($token['error'])) {
            die("Login Google gagal.");
        }

        $client->setAccessToken($token);
        $google_oauth = new Oauth2($client);
        $user_info = $google_oauth->userinfo->get();

        $email = $user_info->email;
        $nama = $user_info->name;

        // Cek apakah user sudah ada
        $user = $this->authModel->getUserByEmail($email);

        if (!$user) {
            // User belum ada, buat akun
            $password_hash = password_hash("user123", PASSWORD_DEFAULT);
            $this->authModel->createUser($email, $password_hash, 'user');
            $user = $this->authModel->getUserByEmail($email);

            if ($user && isset($user['user_id'])) {
                $this->authModel->createSiswaWithUserId($user['user_id'], $nama);
            } else {
                die("Gagal mengambil user setelah pembuatan akun.");
            }
        }

        // Ambil data siswa (baik user baru maupun lama)
        $siswa = $this->authModel->getSiswaByUserId($user['user_id']);

        // Simpan session
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_email'] = $email;
        $_SESSION['role'] = 'user';
        $_SESSION['nama'] = $siswa['nama_lengkap'] ?? $nama;

        header('Location: index.php?page=user_dashboard');
        exit;
    }

    public function registerPost() {
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        if (empty($nama) || empty($email) || empty($password)) {
            $_SESSION['error'] = 'Semua kolom wajib diisi.';
            header('Location: index.php?page=register');
            exit;
        }

        // Cek apakah email sudah digunakan
        $userExist = $this->authModel->getUserByEmail($email);
        if ($userExist) {
            $_SESSION['error'] = 'Email sudah terdaftar.';
            header('Location: index.php?page=register');
            exit;
        }

        // Buat user
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $this->authModel->createUser($email, $password_hash, 'user');
        $user = $this->authModel->getUserByEmail($email);

        if ($user && isset($user['user_id'])) {
            // Generate no_peserta
            $no_peserta = 'NP-NTR-' . str_pad($user['user_id'], 5, '0', STR_PAD_LEFT);
            $this->authModel->createSiswaWithUserId($user['user_id'], $nama, $no_peserta);
        }

        // Set session dan redirect
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_email'] = $email;
        $_SESSION['role'] = 'user';
        $_SESSION['nama'] = $nama;

        header('Location: index.php?page=user_dashboard');
        exit;
    }

    // ======== VIEW REGISTER ========
    public function register() {
        require_once __DIR__ . '/../views/auth/register_user.php';
    }


}
