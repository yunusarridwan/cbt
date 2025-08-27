<?php
class DashboardModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Contoh fungsi untuk mendapatkan data statistik pengguna berdasarkan role
    public function countUsersByRole($role) {
        $sql = "SELECT COUNT(*) as total FROM users WHERE role = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $role);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        return $data['total'] ?? 0;
    }

    // Contoh fungsi lain: mendapatkan data detail user (bisa dikembangkan)
    public function getUserDetails($userId) {
        $sql = "SELECT * FROM users WHERE user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function ruangUjian() {
    AuthMiddleware::requireRole('admin');
 // validasi role
    require_once __DIR__ . '/../views/admin/ruang_ujian.php';
}

}
