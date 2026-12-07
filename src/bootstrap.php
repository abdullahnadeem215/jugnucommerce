<?php
declare(strict_types=1);

use App\Config;
use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Http\Security;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\JugnuController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = __DIR__ . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

$envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_file($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key !== '' && getenv($key) === false) {
            $_ENV[$key] = trim($value, "\"'");
            putenv($key . '=' . $_ENV[$key]);
        }
    }
}

Security::headers();
Security::startSession();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (!str_starts_with($path, '/api/')) {
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'index.html';
    if (!is_file($file)) {
        Response::error('not_found', 'Page not found.', 404);
    }
    header('Content-Type: text/html; charset=utf-8');
    readfile($file);
    exit;
}

$router = new Router();
$write = static function (callable $handler): callable {
    return static function (array $params = []) use ($handler): void {
        Security::verifyCsrf();
        $handler($params);
    };
};
$router->add('GET', '/api/health', static function (): never {
    try {
        Database::connection()->query('SELECT 1');
        Response::json(['status' => 'ok', 'service' => 'smart-commerce']);
    } catch (Throwable $error) {
        error_log('Health check database connection failed: ' . get_class($error));
        Response::error('database_unavailable', 'The store database is temporarily unavailable.', 503);
    }
});
$router->add('GET', '/api/auth/csrf', static fn(): never => AuthController::csrf());
$router->add('GET', '/api/auth/me', static fn(): never => AuthController::me());
$router->add('POST', '/api/auth/register', $write(static fn(): never => AuthController::register()));
$router->add('POST', '/api/auth/login', $write(static fn(): never => AuthController::login()));
$router->add('POST', '/api/auth/logout', $write(static fn(): never => AuthController::logout()));
$router->add('PUT', '/api/auth/profile', $write(static fn(): never => AuthController::profile()));
$router->add('GET', '/api/categories', static fn(): never => ProductController::categories());
$router->add('GET', '/api/products', static fn(): never => ProductController::index());
$router->add('GET', '/api/products/{id}', static fn(array $params): never => ProductController::show($params));
$router->add('GET', '/api/cart', static fn(): never => CartController::show());
$router->add('POST', '/api/cart/items', $write(static fn(): never => CartController::add()));
$router->add('PATCH', '/api/cart/items', $write(static fn(): never => CartController::update()));
$router->add('DELETE', '/api/cart/items', $write(static fn(): never => CartController::clear()));
$router->add('POST', '/api/checkout', $write(static fn(): never => OrderController::checkout()));
$router->add('GET', '/api/orders', static fn(): never => OrderController::index());
$router->add('GET', '/api/orders/{id}', static fn(array $params): never => OrderController::show($params));
$router->add('GET', '/api/admin/orders', static fn(): never => OrderController::adminIndex());
$router->add('PATCH', '/api/admin/orders/{id}', $write(static fn(array $params): never => OrderController::adminStatus($params)));
$router->add('GET', '/api/admin/products', static fn(): never => OrderController::adminProducts());
$router->add('POST', '/api/admin/products', $write(static fn(): never => OrderController::saveProduct()));
$router->add('PUT', '/api/admin/products/{id}', $write(static fn(array $params): never => OrderController::saveProduct($params)));
$router->add('DELETE', '/api/admin/products/{id}', $write(static fn(array $params): never => OrderController::deleteProduct($params)));
$router->add('GET', '/api/jugnu/history', static fn(): never => JugnuController::history());
$router->add('POST', '/api/jugnu/clear', $write(static fn(): never => JugnuController::clear()));
$router->add('POST', '/api/jugnu/message', $write(static fn(): never => JugnuController::message()));

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
} catch (Throwable $error) {
    error_log('Unhandled request error: ' . get_class($error) . ' ' . $error->getMessage());
    Response::error('internal_error', 'Something went wrong. Please try again.', 500);
}
