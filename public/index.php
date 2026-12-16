<?php
/**
 * Front controller aplikasi Best Copy Center - TEFA MPLB.
 */

define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/config/app.php';
require_once BASE_PATH . '/app/helpers/functions.php';

// Autoload class inti, model, dan controller.
spl_autoload_register(static function (string $class): void {
    $paths = [
        BASE_PATH . '/app/core/' . $class . '.php',
        BASE_PATH . '/app/models/' . $class . '.php',
        BASE_PATH . '/app/controllers/' . $class . '.php',
        BASE_PATH . '/app/helpers/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

// Logging.
$logDir = BASE_PATH . '/storage/logs';
if (is_dir($logDir)) {
    ini_set('log_errors', '1');
    ini_set('error_log', $logDir . '/app.log');
}
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '0' : '0');

// Header keamanan.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header('X-XSS-Protection: 0');

// Deteksi base URL (mendukung subfolder htdocs maupun server bawaan PHP).
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$baseUrl = str_replace('\\', '/', dirname($scriptName));
$baseUrl = rtrim($baseUrl, '/');
if ($baseUrl === '.' || $baseUrl === '/') {
    $baseUrl = '';
}
define('BASE_URL', $baseUrl);

Session::start();

// Normalisasi route.
$route = isset($_GET['url']) ? (string) $_GET['url'] : '';
if ($route === '') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($baseUrl !== '' && strpos($path, $baseUrl) === 0) {
        $path = substr($path, strlen($baseUrl));
    }
    $route = trim($path, '/');
    if ($route === 'index.php') {
        $route = '';
    }
}
$route = trim(preg_replace('#/+#', '/', $route), '/');
define('CURRENT_ROUTE', $route);

/**
 * Peta route => [Controller, method, HTTP methods].
 */
$routes = [
    ''                   => ['AuthController', 'splash', ['GET']],
    'splash'             => ['AuthController', 'splash', ['GET']],
    'login'              => ['AuthController', 'showLogin', ['GET']],
    'login/proses'       => ['AuthController', 'login', ['POST']],
    'logout'             => ['AuthController', 'logout', ['POST']],

    'dashboard'          => ['DashboardController', 'admin', ['GET']],
    'kasir/beranda'      => ['DashboardController', 'kasirHome', ['GET']],
    'kasir'              => ['KasirController', 'index', ['GET']],
    'products'           => ['ProductController', 'index', ['GET']],
    'categories'         => ['CategoryController', 'index', ['GET']],
    'transactions'       => ['TransactionController', 'index', ['GET']],
    'reports'            => ['ReportController', 'index', ['GET']],
    'users'              => ['UserController', 'index', ['GET']],
    'profile'            => ['ProfileController', 'index', ['GET']],

    'profile/update'     => ['ProfileController', 'update', ['POST']],
    'profile/password'   => ['ProfileController', 'password', ['POST']],

    'api/products'       => ['ProductController', 'apiPos', ['GET']],
    'api/products/store' => ['ProductController', 'store', ['POST']],
    'api/products/update'=> ['ProductController', 'update', ['POST']],
    'api/products/delete'=> ['ProductController', 'delete', ['POST']],
    'api/products/toggle'=> ['ProductController', 'toggle', ['POST']],
    'api/products/movements' => ['ProductController', 'movements', ['GET']],

    'api/categories/store'  => ['CategoryController', 'store', ['POST']],
    'api/categories/update' => ['CategoryController', 'update', ['POST']],
    'api/categories/delete' => ['CategoryController', 'delete', ['POST']],

    'api/transactions/list'   => ['TransactionController', 'apiList', ['GET']],
    'api/transactions/detail' => ['TransactionController', 'apiDetail', ['GET']],
    'api/transactions/store'  => ['TransactionController', 'store', ['POST']],
    'api/transactions/status' => ['TransactionController', 'updateStatus', ['POST']],
    'api/transactions/delete' => ['TransactionController', 'delete', ['POST']],

    'api/reports'        => ['ReportController', 'apiData', ['GET']],

    'api/users/store'    => ['UserController', 'store', ['POST']],
    'api/users/update'   => ['UserController', 'update', ['POST']],
    'api/users/delete'   => ['UserController', 'delete', ['POST']],

    'exports/pdf'        => ['ReportController', 'exportPdf', ['GET']],
    'exports/excel'      => ['ReportController', 'exportExcel', ['GET']],
];

// Penanganan error global yang ramah pengguna.
set_exception_handler(static function (Throwable $e): void {
    error_log('[BCC ERROR] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    $isJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false
        || strpos(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/api/') !== false
        || strpos(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', 'exports/') !== false;

    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => APP_DEBUG ? $e->getMessage() : 'Terjadi kesalahan pada server.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $errorMessage = APP_DEBUG ? $e->getMessage() : 'Terjadi kesalahan pada server. Silakan coba kembali.';
    $errorFile = APP_DEBUG ? basename($e->getFile()) . ':' . $e->getLine() : '';
    $errorDetails = APP_DEBUG ? $e->getTraceAsString() : '';
    require BASE_PATH . '/app/views/errors/500.php';
    exit;
});

if (!isset($routes[$route])) {
    http_response_code(404);
    $message = 'Halaman yang Anda cari tidak ditemukan.';
    require BASE_PATH . '/app/views/errors/404.php';
    exit;
}

[$controllerClass, $method, $allowedMethods] = $routes[$route];
$httpMethod = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];

if (!in_array($httpMethod, $allowedMethods, true)) {
    http_response_code(405);
    header('Allow: ' . implode(', ', $allowedMethods));
    if (strpos($route, 'api/') === 0) {
        json_response(['success' => false, 'message' => 'Metode request tidak diizinkan.'], 405);
    }
    $message = 'Metode request tidak diizinkan untuk halaman ini.';
    require BASE_PATH . '/app/views/errors/404.php';
    exit;
}

$controller = new $controllerClass();
$controller->{$method}();
