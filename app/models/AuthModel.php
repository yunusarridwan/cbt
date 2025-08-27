<?php
class AuthModel {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getSiswaByUserId($user_id) {
        $stmt = $this->conn->prepare("SELECT * FROM siswa WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }


    public function getUserByUsername($username) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getUserByEmail($email) {
        $stmt = $this->conn->prepare("SELECT user_id, email, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }


    public function createUser($email, $password, $role = 'user') {
        $stmt = $this->conn->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $password, $role);
        return $stmt->execute();
    }

    public function createSiswaWithUserId($user_id, $nama) {
        $cek = $this->conn->prepare("SELECT user_id FROM siswa WHERE user_id = ?");
        $cek->bind_param("i", $user_id);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            return false; // Sudah ada siswa dengan user_id ini
        }

        $no_peserta = 'NP-NTR-' . str_pad($user_id, 5, '0', STR_PAD_LEFT);
        $stmt = $this->conn->prepare("INSERT INTO siswa (user_id, nama_lengkap, no_peserta) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $nama, $no_peserta);

        return $stmt->execute();
    }


    public function getUserByNoPeserta($no_peserta) {
        $sql = "SELECT users.user_id, users.username, users.password, users.role 
                FROM siswa 
                JOIN users ON siswa.user_id = users.user_id 
                WHERE siswa.no_peserta = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $no_peserta);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
