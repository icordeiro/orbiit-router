<?php

use Orbiit\Router\Router;
use Orbiit\Router\Exceptions\RouteNotFoundException;
use Orbiit\Router\Contracts\MiddlewareInterface;

class FakeMiddleware implements MiddlewareInterface
{
    public function handle(mixed $request, callable $next): mixed
    {
        return $next($request);
    }
}

function legacyRouter(): Router
{
    return (new Router("http://localhost:8000"))->setNamespace('Orbiit\Tests\Controllers');
}

test('deve carregar rotas através de atributos nos controllers', function () {
    $router = legacyRouter();
    $router->loadController('FakeController');
    $result = $router->dispatch('/admin/dashboard', 'GET');

    expect($result)->toBe('hello');
});

test('deve lançar exceção 404 quando a rota não existir', function () {
    expect(fn() => legacyRouter()->dispatch('/inexistente', 'GET'))
        ->toThrow(RouteNotFoundException::class);
});
