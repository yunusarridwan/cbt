class App {
    protected $controller = 'AuthController';
    protected $method = 'login';

    public function __construct() {
        $page = $_GET['page'] ?? null;
        $parts = $page ? explode('_', $page) : [];

        if (count($parts) === 2) {
            $controllerName = ucfirst($parts[0]) . 'Controller'; // Contoh: GuruController
            $methodName = $parts[1]; // Contoh: dashboard
        } else {
            $controllerName = 'AuthController';
            $methodName = 'login';
        }

        if (file_exists('../app/controllers/' . $controllerName . '.php')) {
            require_once '../app/controllers/' . $controllerName . '.php';
            $this->controller = new $controllerName;

            if (method_exists($this->controller, $methodName)) {
                $this->method = $methodName;
            }
        }

        call_user_func([$this->controller, $this->method]);
    }
}
