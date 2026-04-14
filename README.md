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
  if ($script_filename !~ "-f"){
    rewrite ^(.*)$ /index.php?route=/$1 break;
  }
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
    public function delete(int $id): string 
    {
        return "User {$id} deleted!";
    }
}
```

#### Implement a Middleware
```php
use Orbiit\Router\Contracts\MiddlewareInterface;

class AuthMiddleware implements MiddlewareInterface
{
    /**
     * Handle the incoming request.
     *
     * @param mixed    $request The request object or data.
     * @param callable $next The next middleware or the controller action.
     * @return mixed   The response generated.
     */
    public function handle(mixed $request, callable $next): mixed 
    {
        // Logic before the controller
        $response = $next($request);
        // Logic after the controller
        return $response;
    }
}
```
#### Dispatch
```php
require "vendor/autoload.php";

$router = new Orbiit\Router\Router("[https://yourdomain.com](https://yourdomain.com)");
$router->setNamespace('App\Controllers');
$router->loadController('DashboardController');

echo $router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
```

## Testing & Quality (Testes e Qualidade)

• **Pest PHP:** 100% automated test coverage.
• **PHPStan:** Level 9 static analysis for maximum safety.

## Credits (Créditos)
- [icordeiro](https://github.com/icordeiro) (Developer)

## License
The MIT License (MIT). Please see [License File](https://github.com/icordeiro/LICENSE) for more
information.