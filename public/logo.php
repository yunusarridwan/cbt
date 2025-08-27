<?php
$path = __DIR__ . '/src/img/logo_sekolah/default.png';

if (file_exists($path)) {
    header('Content-Type: image/png');
    readfile($path);
    exit;
} else {
    http_response_code(404);
    echo 'Logo tidak ditemukan.';
}
