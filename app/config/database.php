<?php
if (!function_exists('getConnection')) {
    function getConnection() {
        $host = 'localhost';
        $user = 'root';
        $pass = '';
        $dbname = 'universalDB';

        $mysqli = new mysqli($host, $user, $pass, $dbname);

        if ($mysqli->connect_error) {
            die("Koneksi database gagal: " . $mysqli->connect_error);
        }

        return $mysqli;
    }
}
