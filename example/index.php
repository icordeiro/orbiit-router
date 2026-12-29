<?php

declare(strict_types=1);

use App\Controllers\UserController;
use Orbiit\Router\Exceptions\{MethodNotAllowedException, RouteNotFoundException};
use Orbiit\Router\Router;

require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/UserController.php';

header('Content-Type: application/json; charset=utf-8');
try {
    $router = new Router(strictRouting: true);
    $router->loadController(UserController::class);
    $path = $_SERVER['REQUEST_URI'] ?? $argv[1] ?? '/user/000184';
    $method = $_SERVER['REQUEST_METHOD'] ?? $argv[2] ?? 'GET';
    $result = $router->dispatch($path, $method);
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (MethodNotAllowedException $e) {
    http_response_code(405);
    header('Allow: ' . implode(', ', $e->getAllowedMethods()));
    echo '{"error":"method_not_allowed"}';
} catch (RouteNotFoundException) {
    http_response_code(404);
    echo '{"error":"not_found"}';
} catch (Throwable $e) {
    http_response_code(500);
    error_log($e::class);
    echo '{"error":"internal_error"}';
}
