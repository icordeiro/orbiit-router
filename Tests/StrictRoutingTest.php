<?php

declare(strict_types=1);

use Orbiit\Router\Attributes\{Group, Route};
use Orbiit\Router\Contracts\MiddlewareInterface;
use Orbiit\Router\Exceptions\{ControllerNotFoundException, MethodNotAllowedException, MiddlewareException, RouteNotFoundException};
use Orbiit\Router\{Pipeline, Router};
use Orbiit\Tests\Controllers\AssetsController;

function assetsRouter(bool $strict = true): Router
{
    $router = new Router('https://local.test/', strictRouting: $strict);
    $router->loadController(AssetsController::class);
    return $router;
}

test('a configuração padrão preserva a exceção anterior para POST sem rota', function () {
    expect(fn() => assetsRouter(false)->dispatch('/api/health', 'POST'))
        ->toThrow(RouteNotFoundException::class);
});

test('a configuração padrão mantém a conversão legada de números', function () {
    expect(assetsRouter(false)->dispatch('/api/codes/000184', 'GET'))->toBe(184);
});

test('o modo estrito aceita a raiz de um grupo com e sem barra', function () {
    $router = assetsRouter();
    expect($router->dispatch('/api', 'GET'))->toBe('root')
        ->and($router->dispatch('/api/', 'GET'))->toBe('root')
        ->and($router->url('root'))->toBe('https://local.test/api');
});

test('o método indevido traz os verbos de Allow sem executar controllers', function () {
    $router = assetsRouter();
    $router->setResolver(static fn() => throw new LogicException('Controller não deveria ser chamado'));
    foreach (['/api/health' => ['GET'], '/api/assets/18' => ['GET', 'DELETE']] as $uri => $allowed) {
        try {
            $router->dispatch($uri, 'POST');
            throw new LogicException('Faltou a exceção HTTP 405');
        } catch (MethodNotAllowedException $e) {
            expect($e->getCode())->toBe(405)->and($e->getAllowedMethods())->toBe($allowed);
        }
    }
});

test('a URL inexistente retorna exceção com código 404', function () {
    try {
        assetsRouter()->dispatch('/api/outro', 'GET');
        throw new LogicException('Faltou a exceção HTTP 404');
    } catch (RouteNotFoundException $e) {
        expect($e->getCode())->toBe(404);
    }
});

test('o roteador mantém zeros, números longos e texto em parâmetros string', function () {
    $router = assetsRouter();
    foreach (['000184', '184', '1e3', '000', 'MP-000184', '999999999999999999999999999'] as $tag) {
        expect($router->dispatch('/api/tags/' . $tag, 'GET'))->toBe($tag);
    }
    expect($router->dispatch('/api/codes/000184', 'GET'))->toBe('000184');
});

test('aceita verbos repetidos, query string e parâmetros em ordem diferente', function () {
    $router = assetsRouter();
    expect($router->dispatch('/api/health?x=1', 'get'))->toBe('ok')
        ->and($router->dispatch('/api/assets/184', 'DELETE'))->toBe(184)
        ->and($router->dispatch('/api/assets/0', 'GET'))->toBe(0)
        ->and($router->dispatch('/api/units/02/assets/184', 'GET'))->toBe('02:184')
        ->and($router->dispatch('/api/weights/2.75', 'GET'))->toBe(2.75);
});

foreach (['/api/assets/abc', '/api/assets/003', '/api/assets/1e3', '/api/assets/1.7',
    '/api/assets/999999999999999999999999999', '/api/weights/1e999'] as $invalidUri) {
    test("valor incompatível em $invalidUri retorna 404", function () use ($invalidUri) {
        expect(fn() => assetsRouter()->dispatch($invalidUri, 'GET'))->toThrow(RouteNotFoundException::class);
    });
}

test('uma URL com caracteres especiais preserva um único segmento', function () {
    $router = assetsRouter();
    $url = $router->url('tag', ['tag' => 'São 09+?#%']);
    expect($url)->toBe('https://local.test/api/tags/S%C3%A3o%2009%2B%3F%23%25')
        ->and($router->dispatch($url, 'GET'))->toBe('São 09+?#%');
});

test('recusa segmentos inválidos em URLs nomeadas', function () {
    $router = assetsRouter();
    foreach ([[], ['tag' => null], ['tag' => ''], ['tag' => '..'], ['tag' => 'A/B'], ['tag' => "A\nB"]] as $params) {
        expect(fn() => $router->url('tag', $params))->toThrow(InvalidArgumentException::class);
    }
});

test('descarta caminhos ambíguos', function () {
    $router = assetsRouter();
    foreach (['//server/api', '/api/tags/a%2Fb', '/api/tags/a%5Cb', '/api/tags/%2e%2e', '/api/tags/%00', '/api/tags/%XY'] as $path) {
        expect(fn() => $router->dispatch($path, 'GET'))->toThrow(RouteNotFoundException::class);
    }
});

test('o resolver recebe a classe canônica do controller', function () {
    $router = assetsRouter();
    $router->setResolver(static function (string $name): object {
        expect($name)->toBe(AssetsController::class);
        return new AssetsController();
    });
    expect($router->dispatch('/api/health', 'GET'))->toBe('ok');
});

test('o modo estrito sinaliza controller ausente', function () {
    expect(fn() => assetsRouter()->loadController('MissingExampleController'))
        ->toThrow(ControllerNotFoundException::class);
});

final class BrokenMapping
{
    #[Route('/bad/{tag}')]
    public function broken(string $code): string
    {
        return $code;
    }
}

test('detecta placeholders incompatíveis ao carregar o controller', function () {
    expect(fn() => assetsRouter()->loadController(BrokenMapping::class))->toThrow(LogicException::class);
});

final class MarkerMiddleware implements MiddlewareInterface
{
    public function __construct(private string $marker)
    {
    }

    public function handle(mixed $request, callable $next): mixed
    {
        if ($this->marker === 'deny') {
            return 'blocked';
        }
        return $this->marker . '(' . $next($request) . ')';
    }
}

#[Group('/admin', ['session'])]
final class ProtectedController
{
    #[Route('/inventory', middlewares: ['permission'])]
    public function show(): string
    {
        return 'inventory';
    }
}

test('os middlewares injetados executam na ordem grupo, rota e controller', function () {
    $pipeline = new Pipeline(static fn(string $key) => new MarkerMiddleware($key));
    $router = new Router(pipeline: $pipeline, strictRouting: true);
    $router->loadController(ProtectedController::class);
    expect($router->dispatch('/admin/inventory', 'GET'))->toBe('session(permission(inventory))');
});

test('um bloqueio interrompe a resolução da cadeia e do controller', function () {
    $pipeline = new Pipeline(static function (string $key): MarkerMiddleware {
        expect($key)->toBe('session');
        return new MarkerMiddleware('deny');
    });
    $router = new Router(pipeline: $pipeline, strictRouting: true);
    $router->loadController(ProtectedController::class);
    $router->setResolver(static fn() => throw new LogicException('Não deveria instanciar'));
    expect($router->dispatch('/admin/inventory', 'GET'))->toBe('blocked');
});

test('um resolver inválido falha antes da execução do controller', function () {
    $router = new Router(pipeline: new Pipeline(static fn() => new stdClass()), strictRouting: true);
    $router->loadController(ProtectedController::class);
    expect(fn() => $router->dispatch('/admin/inventory', 'GET'))->toThrow(MiddlewareException::class);
});
