<?php

use Orbiit\Router\Router;
use Orbiit\Router\Exceptions\RouteNotFoundException;
use Orbiit\Router\Contracts\MiddlewareInterface; // Adicione este import

class FakeMiddleware implements MiddlewareInterface 
{
    public function handle(mixed $request, callable $next): mixed 
    {
        return $next($request);
    }
}

/**
 * @var \PHPUnit\Framework\TestCase $this
 * @property \Orbiit\Router\Router $router
 */
beforeEach(function () {
    $this->router = new Router("http://localhost:8000");
    $this->router->setNamespace('Orbiit\Tests\Controllers');
});

test('deve carregar rotas através de atributos nos controllers', function () {
    $this->router->loadController('FakeController');
    $result = $this->router->dispatch('/admin/dashboard', 'GET');
    
    expect($result)->toBe('hello');
});

test('deve lançar exceção 404 quando a rota não existir', function () {
    expect(fn() => $this->router->dispatch('/inexistente', 'GET'))
        ->toThrow(RouteNotFoundException::class);
});