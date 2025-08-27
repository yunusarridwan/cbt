<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class LoginGoogleController {
    public function index() {
        session_start();
        $mysqli = getConnection();

        $client = new Google_Client();
        $client->setClientId('xxx');
        $client->setClientSecret('xxx');
        $client->setRedirectUri('http://localhost/ppdb-online/index.php?page=login-google');
        $client->addScope("email");
        $client->addScope("profile");

        if (isset($_GET['code'])) {
            $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
            $client->setAccessToken($token);

            $google_oauth = new \Google\Service\Oauth2($client);
            $user_info = $google_oauth->userinfo->get();

            $email = $user_info->email;
            $nama  = $user_info->name;
            $password_hash = password_hash("user123", PASSWORD_DEFAULT);

            $stmt = $mysqli->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                // Insert ke users
                $stmt_insert_user = $mysqli->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
                $role = 'user';
                $stmt_insert_user->bind_param('sss', $email, $password_hash, $role);
                $stmt_insert_user->execute();
                $user_id = $stmt_insert_user->insert_id;

                // Insert ke siswa
                $stmt_insert_siswa = $mysqli->prepare("INSERT INTO siswa (user_id, email, nama_lengkap) VALUES (?, ?, ?)");
                $stmt_insert_siswa->bind_param('iss', $user_id, $email, $nama);
                $stmt_insert_siswa->execute();
            } else {
                $user = $result->fetch_assoc();
                $role = $user['role'] ?? 'user';
            }

            $_SESSION['user_email'] = $email;
            $_SESSION['role'] = $role;
            header('Location: user/dashboard.php');
            exit;
        } else {
            $auth_url = $client->createAuthUrl();
            header('Location: ' . filter_var($auth_url, FILTER_SANITIZE_URL));
            exit;
        }
    }
}
