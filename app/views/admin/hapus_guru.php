<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include dirname(__DIR__, 2) . '/config/database.php';
$mysqli = getConnection();

if (!isset($_GET['id'])) {
    die('ID tidak ditemukan.');
}

$id = intval($_GET['id']);

if ($id > 0) {
    // Ambil user_id dari data_guru
    $stmt = $mysqli->prepare("SELECT user_id FROM data_guru WHERE id = ?");
    if (!$stmt) {
        die('Prepare failed: ' . $mysqli->error);
    }
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        die('Execute failed: ' . $stmt->error);
    }
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    if ($data) {
        $user_id = intval($data['user_id']);

        // Hapus data_guru
        $stmt1 = $mysqli->prepare("DELETE FROM data_guru WHERE id = ?");
        if (!$stmt1) {
            die('Prepare delete data_guru failed: ' . $mysqli->error);
        }
        $stmt1->bind_param("i", $id);
        if (!$stmt1->execute()) {
            die('Execute delete data_guru failed: ' . $stmt1->error);
        }

        // Hapus users
        $stmt2 = $mysqli->prepare("DELETE FROM users WHERE id = ?");
        if (!$stmt2) {
            die('Prepare delete users failed: ' . $mysqli->error);
        }
        $stmt2->bind_param("i", $user_id);
        if (!$stmt2->execute()) {
            die('Execute delete users failed: ' . $stmt2->error);
        }

        header("Location: index.php?page=ruang_guru&success=hapus");
        exit;

    } else {
        die('Data guru tidak ditemukan.');
    }
} else {
    die('ID tidak valid.');
}
