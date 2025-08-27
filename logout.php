<?php
session_start();
// Hapus semua variabel sesi
$_SESSION = [];
session_unset();
session_destroy();
header("Location: index.php?page=login");
exit;
