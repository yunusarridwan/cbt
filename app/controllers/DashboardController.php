<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/DashboardModel.php';

class DashboardController {
    private $db;
    private $dashboardModel;

    public function __construct($db) {
        $this->db = $db;
        $this->dashboardModel = new DashboardModel($db);
    }

    public function dashboard() {
        AuthMiddleware::requireRole('user');

        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            header("Location: index.php?page=login");
            exit;
        }

        // Ambil data siswa dari database
        require_once __DIR__ . '/../models/AuthModel.php';
        $authModel = new AuthModel($this->db);
        $siswa = $authModel->getSiswaByUserId($userId);

        if (!$siswa) {
            die("Data siswa tidak ditemukan.");
        }

        // Kirim data siswa ke view
        require_once __DIR__ . '/../views/dashboard/user_dashboard.php';
    }

    public function userDashboard() {
        AuthMiddleware::requireRole('user');
        require_once __DIR__ . '/../views/dashboard/user_dashboard.php';
    }

    public function adminDashboard() {
        AuthMiddleware::requireRole('admin');
        $mysqli = getConnection();

        $query = $mysqli->query("SELECT nama_sekolah, logo_path FROM profil_sekolah LIMIT 1");
        $data = $query->fetch_assoc();

        $namaSekolah = htmlspecialchars($data['nama_sekolah'] ?? 'Nama Sekolah');
        $logoSekolah = $data['logo_path'] ?? 'default.png';

        require __DIR__ . '/../views/dashboard/admin_dashboard.php';
    }

    public function guruDashboard() {
        AuthMiddleware::requireRole('guru');
        require_once __DIR__ . '/../views/dashboard/guru_dashboard.php';
    }

    public function ruangGuru() {
        AuthMiddleware::requireRole('admin');
        require_once __DIR__ . '/../views/admin/ruang_guru.php';
    }

    public function ruangUjian() {
        AuthMiddleware::requireRole('admin');
        require_once __DIR__ . '/../views/admin/input_rombel.php';
    }

    public function formEditProfilAdmin() {
    AuthMiddleware::requireRole('admin');

    $id = $_SESSION['user_id'];
    $conn = getConnection();

    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    if (!$data) {
        die('Data tidak ditemukan.');
    }

    include __DIR__ . '/../views/admin/edit_profil_admin.php';
}

}

