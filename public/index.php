<?php

// Require Configuration and Environment Loader
require_once __DIR__ . '/../config/config.php';

// PSR-4 Autoloader for App namespace
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Core\Router;
use App\Middleware\JsonMiddleware;
use App\Middleware\AuthMiddleware;
use App\Controllers\AuthController;
use App\Controllers\PatientController;

// Initialize Request Container
$request = [
    'headers' => getallheaders() ?: [],
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
    'uri' => $_SERVER['REQUEST_URI'] ?? '/'
];

// Apply Global JsonMiddleware
JsonMiddleware::handle($request);

// Instantiate Router
$router = new Router();

// Public Authentication Routes
$router->post('/api/register', [AuthController::class, 'register']);
$router->post('/api/login', [AuthController::class, 'login']);

// Protected Patient Routes
$router->get('/api/patients', [PatientController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/patients', [PatientController::class, 'create'], [AuthMiddleware::class]);
$router->get('/api/patients/{id}', [PatientController::class, 'show'], [AuthMiddleware::class]);
$router->put('/api/patients/{id}', [PatientController::class, 'update'], [AuthMiddleware::class]);
$router->delete('/api/patients/{id}', [PatientController::class, 'delete'], [AuthMiddleware::class]);

// Dispatch Request
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$router->dispatch($requestUri, $requestMethod, $request);
