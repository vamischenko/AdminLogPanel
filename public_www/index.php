<?php

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/router.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/ExportController.php';
require_once __DIR__ . '/middleware/CsrfMiddleware.php';

$router = new Router();

$router->post('/api/auth/login', [AuthController::class, 'login']);
$router->post('/api/auth/logout', [AuthController::class, 'logout']);
$router->get('/api/auth/me', [AuthController::class, 'me']);
$router->get('/api/auth/csrf', function() {
    require_once __DIR__ . '/middleware/CsrfMiddleware.php';
    echo json_encode(['csrf_token' => CsrfMiddleware::generateToken()]);
});

$router->get('/api/admin/accounts', [AdminController::class, 'getAccounts']);
$router->post('/api/admin/accounts', [AdminController::class, 'createAccount']);
$router->put('/api/admin/accounts/{id}', [AdminController::class, 'updateAccount']);
$router->delete('/api/admin/accounts/{id}', [AdminController::class, 'deleteAccount']);

$router->get('/api/admin/logs', [AdminController::class, 'getLogs']);
$router->delete('/api/admin/logs/{id}', [AdminController::class, 'deleteLog']);
$router->get('/api/admin/logs/export', [ExportController::class, 'exportAdminLogs']);

$router->get('/api/admin/statistics', [AdminController::class, 'getStatistics']);

$router->get('/api/user/logs', [UserController::class, 'getLogs']);
$router->get('/api/user/logs/export', [ExportController::class, 'exportUserLogs']);

$router->get('/', function() {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/views/index.html');
});

try {
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (strpos($uri, '/api/') === 0) {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
    }
    $router->dispatch();
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
