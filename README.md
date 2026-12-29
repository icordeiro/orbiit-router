# Orbiit Router @Orbiit

[![PHP Version](https://img.shields.io/badge/php-%3E%3D%208.5-8892bf.svg?style=flat-square)](https://php.net)
[![License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)

###### Modern, fast and type-safe. The Orbiit Router is a PHP routing component built for high-performance SaaS and Retail applications. Leverages the power of native **PHP 8.5 Attributes** to provide a clean, declarative way to manage your application's flow.


Moderno, rápido e tipado. O Orbiit Router é um componente de rotas PHP construído para aplicações SaaS e Varejo de alta performance. Aproveita o poder dos **Attributes nativos do PHP 8.5** para fornecer uma maneira limpa e declarativa de gerenciar o fluxo da sua aplicação.

---

## Why Orbiit Router? (Por que Orbiit Router?)

The Orbiit Router was designed to overcome the limitations of centralized routing files. Instead of managing a massive `routes.php` file, Orbiit allows you to define your infrastructure directly where the logic happens.

1. **Decentralized Logic:** Routes are defined in Controllers, making maintenance intuitive.
2. **Native PHP 8.5 Power:** Uses Attributes and Enums for a 100% type-safe experience.
3. **Onion Pipeline:** A robust middleware chain that allows pre and post-processing.

---

## Highlights (Destaques)

* **Native Attributes:** Define routes and groups directly in your controllers.
* **Onion Middleware Pipeline:** Robust execution chain for request interception.
* **High Performance:** Optimized Reflection and Regex dispatching.
* **Type Safe:** Native support for PHP 8.5 Enums and strict typing.

---

## Modo estrito · proposta 1.2

Para ativar as correções de tipos, rotas de grupos e respostas 405, use `new Router(strictRouting: true)`. O construtor sem essa opção mantém a resolução legada. Consulte o [guia de migração](docs/roteamento-estrito.md) e o [exemplo JSON](example/index.php). O comando abaixo instala a versão publicada no Packagist. Para testar o candidato, use o código deste checkout.

## Installation (Instalação)

Orbiit Router is available via Composer:

```bash
composer require orbiit/router
```
## Server Configuration (Configuração do Servidor)

To use Orbiit Router, you must redirect all traffic to your index.php.

#### Apache (.htaccess)
```apacheconfig
RewriteEngine On
RewriteCond %{SCRIPT_FILENAME} !-f
RewriteCond %{SCRIPT_FILENAME} !-d
RewriteRule ^(.*)$ index.php?route=/$1 [L,QSA]
```

#### Nginx
```nginxconfig
location / {
    try_files $uri $uri/ /index.php?route=$uri&$args;
}
```
## Quick Start (Início Rápido)

#### Define your Controller

```php
namespace App\Controllers;

use Orbiit\Router\Attributes\{Route, Group};
use Orbiit\Router\Enums\Method;

#[Group(prefix: '/admin', middlewares: [AuthMiddleware::class])]
class DashboardController 
{
    #[Route(path: '/stats', method: Method::GET, name: 'admin.stats')]
    public function index(): string 
    {
        return "Welcome to the retail dashboard!";
    }

    #[Route(path: '/user/{id}', method: Method::DELETE)]
    public function delete(int $id): string // The 'id' is automatically cast to int!
    {
        return "User {$id} deleted!";
    }
}
```
#### RESTFul Example
```php
#[Group(prefix: '/api/v1/products')]
class ProductController 
{
    #[Route(path: '/', method: Method::GET)]
    public function list(): array 
    {
        return ['product1', 'product2']; // List all
    }

    #[Route(path: '/', method: Method::POST)]
    public function store(): string 
    {
        return "Product created successfully!";
    }

    #[Route(path: '/{id}', method: Method::PUT)]
    public function update(int $id): string 
    {
        return "Product {$id} updated!";
    }

    #[Route(path: '/{id}', method: Method::DELETE)]
    public function destroy(int $id): string 
    {
        return "Product {$id} removed!";
    }
}
```
**HTTP methods.** Use the HTTP verb supplied by the server. Supported methods are defined in `src/Enums/Method.php`. HEAD and OPTIONS need explicit routes.

#### Middleware and controller resolution

Use `new Pipeline(resolver: $resolveMiddleware)` for middleware construction and `$router->setResolver($resolveController)` for controllers. The two callbacks are independent. Middleware may stop the request by returning a response instead of invoking `$next`. Keep business authorization in the application.

#### Dispatch

The [runnable example](example/index.php) maps missing routes to 404 and known paths with unsupported methods to 405. In strict mode, send the allowed methods supplied by the exception in the HTTP Allow header. Unexpected failures get a generic 500 response. Do not expose exception messages in public responses.

## 💡 Pro Tips

### 1. Always implement the Interface
Ensure your middlewares implement `Orbiit\Router\Contracts\MiddlewareInterface`. If they don't, the `Pipeline` will throw a `MiddlewareException`.

### 2. Dependency Injection
The `$next` parameter in your middleware is a `callable`. To continue the request flow, you **must** return `$next($request)`.

### 3. Namespace Auto-discovery
When using `loadController`, ensure the namespace matches your `composer.json` PSR-4 configuration.

## Testing & Quality (Testes e Qualidade)

Run the test suite and static analysis from the project root.

```bash
composer install
composer check
```

## Credits (Créditos)
- [icordeiro](https://github.com/icordeiro) (Developer)

## License
The MIT License (MIT). Please see [License File](https://github.com/icordeiro/orbiit-router/LICENSE) for more
information.
