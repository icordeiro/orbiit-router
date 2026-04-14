<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Orbiit\Router\Router;

// Simulating the environment
$router = new Router();
$router->setNamespace('App\Controllers');

// In a real app, you could scan a directory and load all controllers automatically
$router->loadController('UserController');

try {
    // Simulating a request: GET /user/123
    $uri = '/user/123';
    $method = 'GET';

    echo $router->dispatch($uri, $method);

} catch (\Exception $e) {
    http_response_code((int)$e->getCode() ?: 500);
    echo "Error: " . $e->getMessage();
}