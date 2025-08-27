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
    public function login() {
        require_once __DIR__ . '/../views/auth/login_user.php';
    }

    public function adminLogin() {
        require_once __DIR__ . '/../views/auth/login_admin.php';
    }

    public function guruLogin() {
        require_once __DIR__ . '/../views/auth/login_guru.php';
    }

    // ======== POST LOGIN (UMUM) ========
    public function loginPost() {
        $role = $_POST['role'] ?? 'user';
        $password = trim($_POST['password'] ?? '');

        switch ($role) {
            case 'admin':
                $this->handleAdminLogin($password);
                break;
            case 'guru':
                $this->handleGuruLogin($password);
                break;
            default:
                $this->handleUserLogin($password);
                break;
        }
    }

    // === LOGIN SISWA DENGAN NO_PESERTA ===
    private function handleUserLogin($password) {
        $no_peserta = trim($_POST['no_peserta'] ?? '');

        if ($no_peserta === '' || $password === '') {
            $_SESSION['error'] = 'No Peserta dan Password wajib diisi.';
            header('Location: index.php?page=login');
            exit;
        }

        $user = $this->authModel->getUserByNoPeserta($no_peserta);

        $this->processLoginResult($user, $password, 'login');
    }

    // === LOGIN ADMIN DENGAN USERNAME ===
    private function handleAdminLogin($password) {
        $username = trim($_POST['username'] ?? '');

        if ($username === '' || $password === '') {
            $_SESSION['error'] = 'Username dan Password wajib diisi.';
            header('Location: index.php?page=admin_login');
            exit;
        }

        $user = $this->authModel->getUserByUsername($username);

        $this->processLoginResult($user, $password, 'admin_login');
    }

    // === LOGIN GURU DENGAN USERNAME ===
    private function handleGuruLogin($password) {
        $username = trim($_POST['username'] ?? '');

        if ($username === '' || $password === '') {
            $_SESSION['error'] = 'Username dan Password wajib diisi.';
            header('Location: index.php?page=guru_login');
            exit;
        }

        $user = $this->authModel->getUserByUsername($username);

        $this->processLoginResult($user, $password, 'guru_login');
    }

    // ======== VERIFIKASI LOGIN DAN REDIRECT ========
    private function processLoginResult($user, $password, $redirectPage) {
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];

            switch ($user['role']) {
                case 'admin':
                    header('Location: index.php?page=admin_dashboard');
                    break;
                case 'guru':
                    header('Location: index.php?page=guru_dashboard');
                    break;
                default:
                    header('Location: index.php?page=user_dashboard');
                    break;
            }
            exit;
        } else {
            $_SESSION['error'] = 'Login gagal. Periksa data Anda.';
            header('Location: index.php?page=' . $redirectPage);
            exit;
        }
    }

    // ======== LOGOUT ========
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

            if ($user && isset($user['id'])) {
                $this->authModel->createSiswaWithUserId($user['id'], $nama);
            } else {
                die("Gagal mengambil user setelah pembuatan akun.");
            }
        }

        // Ambil data siswa
        $siswa = $this->authModel->getSiswaByUserId($user['id']);

        // Simpan session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $email;
        $_SESSION['role'] = 'user';
        $_SESSION['nama'] = $siswa['nama_lengkap'] ?? $nama;

        header('Location: index.php?page=user_dashboard');
        exit;
    }

    // ======== REGISTER SISWA ========
    public function registerPost() {
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        if (empty($nama) || empty($email) || empty($password)) {
            $_SESSION['error'] = 'Semua kolom wajib diisi.';
            header('Location: index.php?page=register');
            exit;
        }

        // Cek email sudah ada?
        $userExist = $this->authModel->getUserByEmail($email);
        if ($userExist) {
            $_SESSION['error'] = 'Email sudah terdaftar.';
            header('Location: index.php?page=register');
            exit;
        }

        // Buat user baru
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $this->authModel->createUser($email, $password_hash, 'user');
        $user = $this->authModel->getUserByEmail($email);

        if ($user && isset($user['id'])) {
            $no_peserta = 'NP-NTR-' . str_pad($user['id'], 5, '0', STR_PAD_LEFT);
            $this->authModel->createSiswaWithUserId($user['id'], $nama, $no_peserta);
        }

        // Set session & redirect
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $email;
        $_SESSION['role'] = 'user';
        $_SESSION['nama'] = $nama;

        header('Location: index.php?page=user_dashboard');
        exit;
    }

    public function register() {
        require_once __DIR__ . '/../views/auth/register_user.php';
    }
}
