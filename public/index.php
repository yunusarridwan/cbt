<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Autoload dan konfigurasi
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/controllers/AdminController.php';
require_once __DIR__ . '/../app/controllers/GuruController.php';
require_once __DIR__ . '/../app/controllers/UserController.php';
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';

$routes = require_once __DIR__ . '/../routes/web.php';
$page = $_GET['page'] ?? 'login';

// Database connection (sekali saja)
$mysqli = getConnection();

/**
 * Jalankan controller + method + parameter
 */
function dispatch($controllerClass, $method, $params = [], $mysqli = null)
{
    $controllerReflection = new ReflectionClass($controllerClass);
    $constructor = $controllerReflection->getConstructor();
    $needsDb = $constructor && $constructor->getNumberOfParameters() > 0;

    $controllerInstance = $needsDb
        ? $controllerReflection->newInstance($mysqli)
        : $controllerReflection->newInstance();

    call_user_func_array([$controllerInstance, $method], $params);

    // Hentikan eksekusi setelah controller berjalan
    exit;
}

// Routing utama
if (array_key_exists($page, $routes)) {
    [$controllerClass, $method] = $routes[$page];

    // Siapkan parameter GET (tanpa 'page')
    $params = [];

    if ($page === 'kerjakan') {
        $params[] = $_GET['id_ruang_kelas'] ?? null;
        $params[] = $_GET['soal_id'] ?? null;
    } else {
        foreach ($_GET as $key => $value) {
            if ($key !== 'page') {
                $params[] = $value;
            }
        }
    }

    // Jalankan controller + method
    dispatch($controllerClass, $method, $params, $mysqli);
} else {
    http_response_code(404);
    echo "404 - Halaman tidak ditemukan";
    exit;
}
