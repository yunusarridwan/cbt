<?php
class AuthMiddleware
{
    public static function requireRole($role)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Hindari redirect loop jika user sedang di halaman login
        $currentPage = $_GET['page'] ?? '';
        $loginPages = ['login-post', 'admin_login', 'guru_login'];

        if (in_array($currentPage, $loginPages)) {
            return; // biarkan halaman login terbuka tanpa redirect
        }

        // Jika role yang diminta adalah array, cek salah satu cocok
        if (is_array($role)) {
            if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $role)) {
                self::redirectToLogin($role);
            }
        } else {
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
                self::redirectToLogin($role);
            }
        }
    }

    private static function redirectToLogin($role)
    {
        // Jika role berupa array, ambil role pertama untuk redirect
        if (is_array($role)) {
            $role = $role[0];
        }

        // Tentukan halaman login berdasarkan role
        switch ($role) {
            case 'admin':
                $redirect = 'admin_login';
                break;
            case 'guru':
                $redirect = 'guru_login';
                break;
            case 'user':
            default:
                $redirect = 'login-post';
                break;
        }

        header("Location: index.php?page=$redirect");
        exit;
    }
}
