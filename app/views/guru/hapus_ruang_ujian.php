<?php
require_once __DIR__ . '/../../../app/config/database.php';
$db = getConnection();

$id = $_GET['id'] ?? null;

if ($id) {
    $stmt = $db->prepare("DELETE FROM ruang_ujian WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header("Location: ?page=list_ruang_ujian");
exit;
