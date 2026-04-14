<?php

declare(strict_types=1);

namespace Orbiit\Router;

use Orbiit\Router\Attributes\{Route, Group};
use Orbiit\Router\Exceptions\{
    RouteNotFoundException,
    MethodNotAllowedException,
    ForbiddenException,
    ControllerNotFoundException
};
use Orbiit\Router\Enums\Method;
use ReflectionClass;

/**
 * Orbiit Router Engine
 * * A high-performance, modern routing system for PHP 8.5+.
 * It leverages native Attributes for route definition, supporting
 * Clean Architecture, SOLID principles, and optimized Regex matching.
 * * @package Orbiit\Router
 * @author icordeiro <github.com/icordeiro>
 */
class Router
{
    /** @var array<string, mixed> */
    private array $routes = [];

    /** @var array<string, string> Map of name => path */
    private array $namedRoutes = [];

    /** @var string|null The base namespace for controller discovery */
    private ?string $namespace = null;

    /** @var Pipeline The middleware execution engine */
    private Pipeline $pipeline;

    /**
     * @param string $baseUrl The root URL of the application.
     * @param Pipeline|null $pipeline Optional custom pipeline injection.
     */
    public function __construct(
        private string $baseUrl = "http://localhost:8000",
        ?Pipeline $pipeline = null
    ) {

        $this->pipeline = $pipeline ?? new Pipeline();

        foreach (Method::cases() as $method) {
            $this->routes[$method->value] = [];
        }
    }

    /**
     * Sets the base namespace for the application controllers.
     */
    public function setNamespace(string $namespace): self
    {
        $this->namespace = rtrim($namespace, '\\');
        return $this;
    }

    /**
     * Scans a Controller class for #[Group] and #[Route] attributes.
     */
    public function loadController(string $controllerClassName): void
    {
        $namespace = rtrim($this->namespace ?? '', '\\');
        $className = ltrim($controllerClassName, '\\');
        $fullPath = $namespace . '\\' . $className;

        if (!class_exists($fullPath)) {
            return;
        }

        $reflection = new ReflectionClass($fullPath);

        $groupAttr = $reflection->getAttributes(Group::class)[0] ?? null;
        $groupData = $groupAttr?->newInstance();

        foreach ($reflection->getMethods() as $method) {
            $attributes = $method->getAttributes();

            foreach ($attributes as $attr) {
                if ($attr->getName() !== Route::class && !str_ends_with($attr->getName(), '\Route')) {
                    continue;
                }

                /** @var Route $route */
                $route = $attr->newInstance();

                $prefix = $groupData ? rtrim($groupData->prefix, '/') : '';
                $routePath = '/' . ltrim($route->path, '/');
                $path = $prefix . $routePath;

                $middlewares = array_merge($groupData->middlewares ?? [], $route->middlewares ?? []);

                if ($route->name) {
                    $this->namedRoutes[$route->name] = $path;
                }

                $this->addRoute($route->method, $path, [$fullPath, $method->getName()], $middlewares);
            }
        }
    }

    /**
     * Generates a URL for a named route.
     * 
     * @param string $name The route name (e.g., "user.show").
     * @param array<string, mixed> $params 
     * @return string The generated URL.
     * @throws \InvalidArgumentException If the route name does not exist.
     */
    public function url(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \InvalidArgumentException("Route named '{$name}' not found.");
        }

        $path = $this->namedRoutes[$name];

        // Substitui os {param} pelos valores do array $params
        foreach ($params as $key => $value) {
            $path = str_replace("{{$key}}", (string)$value, $path);
        }

        return $this->baseUrl . $path;
    }

    /**
     * Registers a route into the internal collection.
     * 
     * @param string|array<int, string>|\Closure $handler
     * @param array<int, string> $middlewares
     */
    private function addRoute(Method $method, string $path, mixed $handler, array $middlewares): void
    {
        // Garante que o path comece com / e não termine com / (a menos que seja a raiz)
        $path = '/' . ltrim(trim($path), '/');

        // Usa Named Capturing Groups para extrair parâmetros automaticamente
        $regex = preg_quote($path, '#');
        $regex = preg_replace('/\\\{(\w+)\\\}/', '(?P<$1>[^/]+)', $regex);

        // Acessamos o ->value do Enum para usar como chave do array
        $this->routes[$method->value][] = [
            'path' => $path,
            'regex' => "#^" . $regex . "$#u",
            'handler' => $handler,
            'middlewares' => $middlewares
        ];
    }

    /**
     * Matches the current request and dispatches the handler.
     */
    public function dispatch(string $uri, string $method): mixed
    {
        $parsedUrl = parse_url($uri, PHP_URL_PATH);
        $path = is_string($parsedUrl) ? $parsedUrl : '/';

        $uri = '/' . trim((string) $path, '/');
        $method = strtoupper($method);

        if (!empty($this->routes[$method])) {
            print_r(array_column($this->routes[$method], 'path'));
        }

        if (!isset($this->routes[$method])) {
            throw new MethodNotAllowedException("HTTP method {$method} is not supported.");
        }

        foreach ($this->routes[$method] as $route) {
            if (preg_match($route['regex'], $uri, $matches)) {
                $params = array_filter($matches, fn($key) => !is_int($key), ARRAY_FILTER_USE_KEY);

                return $this->execute(
                    $route['handler'],
                    array_values($route['middlewares']),
                    $params
                );
            }
        }

        throw new RouteNotFoundException("Route '{$uri}' not found for method '{$method}'.");
    }

    /**
     * @param mixed $handler
     * @param array<int, string> $middlewares
     * @param array<string, mixed> $params
     */
    public function execute(mixed $handler, array $middlewares, array $params): mixed
    {
        $controllerAction = function ($request) use ($handler, $params) {
            $processedParams = array_map(
                fn($v) => is_numeric($v) ? $v + 0 : $v,
                $params
            );

            if (is_array($handler) && is_string($handler[0])) {
                [$className, $method] = $handler;

                if (!class_exists($className)) {
                    throw new ControllerNotFoundException("Controller class '{$className}' not found.");
                }

                $instance = new $className();
                return $instance->{$method}(...$processedParams);
            }

            return $handler(...$processedParams);
        };

        return $this->pipeline->execute($_SERVER, $middlewares, $controllerAction);
    }
}
