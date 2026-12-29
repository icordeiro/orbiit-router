<?php

declare(strict_types=1);

namespace Orbiit\Router;

use Orbiit\Router\Attributes\{Route, Group};
use Orbiit\Router\Exceptions\{
    RouteNotFoundException,
    MethodNotAllowedException,
    ControllerNotFoundException
};
use Orbiit\Router\Enums\Method;
use ReflectionClass;
use ReflectionMethod;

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
    /** @var array<string, list<array{arguments: ?RouteArguments, path: string, regex: string, handler: mixed, middlewares: array<int, string>}>> */
    private array $routes = [];

    /** @var array<string, string> Map of name => path */
    private array $namedRoutes = [];

    /** @var string|null The base namespace for controller discovery */
    private ?string $namespace = null;

    /** @var Pipeline The middleware execution engine */
    private Pipeline $pipeline;

    /** @var \Closure|null Custom service resolver for DI Containers */
    private ?\Closure $resolver = null;

    /**
     * @param string $baseUrl The root URL of the application.
     * @param Pipeline|null $pipeline Optional custom pipeline injection.
     */
    public function __construct(
        private string $baseUrl = "http://localhost:8000",
        ?Pipeline $pipeline = null,
        private readonly bool $strictRouting = false,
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
            if ($this->strictRouting) {
                throw new ControllerNotFoundException($fullPath);
            }
            return;
        }

        $reflection = new ReflectionClass($fullPath);
        if ($this->strictRouting) {
            $fullPath = $reflection->getName();
        }

        $groupAttr = $reflection->getAttributes(Group::class)[0] ?? null;
        $groupData = $groupAttr?->newInstance();

        foreach ($reflection->getMethods() as $method) {
            $attributes = $this->strictRouting
                ? $method->getAttributes(Route::class, \ReflectionAttribute::IS_INSTANCEOF)
                : $method->getAttributes();

            foreach ($attributes as $attr) {
                if (!$this->strictRouting && $attr->getName() !== Route::class && !str_ends_with($attr->getName(), '\Route')) {
                    continue;
                }

                /** @var Route $route */
                $route = $attr->newInstance();

                $prefix = $groupData ? rtrim($groupData->prefix, '/') : '';
                $routePath = '/' . ltrim($route->path, '/');
                $path = $prefix . $routePath;
                if ($this->strictRouting) {
                    if (!$method->isPublic() || $method->isAbstract()) {
                        throw new \LogicException("Route '$path' must target a public concrete method.");
                    }
                    $path = rtrim($path, '/') ?: '/';
                }

                $middlewares = array_merge($groupData->middlewares ?? [], $route->middlewares);

                $this->addRoute($route->method, $path, [$fullPath, $method->getName()], $middlewares, $method);
                if ($route->name) {
                    $this->namedRoutes[$route->name] = $path;
                }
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

        if ($this->strictRouting) {
            $path = preg_replace_callback('/\{(\w+)\}/', static function (array $match) use ($params): string {
                $value = $params[$match[1]] ?? null;
                if (!is_string($value) && !is_int($value) && !is_float($value)) {
                    throw new \InvalidArgumentException("Missing or invalid parameter '{$match[1]}'.");
                }
                $value = (string) $value;
                if (in_array($value, ['', '.', '..'], true) || strpbrk($value, "/\\") !== false
                    || preg_match('/[\x00-\x1f\x7f]/', $value) || !preg_match('//u', $value)) {
                    throw new \InvalidArgumentException("Invalid path segment '{$match[1]}'.");
                }
                return rawurlencode($value);
            }, $path);
            return rtrim($this->baseUrl, '/') . $path;
        }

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
    private function addRoute(Method $method, string $path, mixed $handler, array $middlewares, ReflectionMethod $action): void
    {
        // Garante que o path comece com / e não termine com / (a menos que seja a raiz)
        $path = '/' . ltrim(trim($path), '/');

        // Usa Named Capturing Groups para extrair parâmetros automaticamente
        $regex = preg_quote($path, '#');
        $regex = preg_replace('/\\\{(\w+)\\\}/', '(?P<$1>[^/]+)', $regex);

        $arguments = $this->strictRouting ? RouteArguments::compile($path, $action) : null;
        $this->routes[$method->value][] = [
            'arguments' => $arguments,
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
        if ($this->strictRouting && (str_starts_with($uri, '//') || preg_match('/[\x00-\x1f\x7f]/', $uri))) {
            throw new RouteNotFoundException();
        }
        $parsedUrl = parse_url($uri, PHP_URL_PATH);
        $path = is_string($parsedUrl) ? $parsedUrl : '/';

        if ($this->strictRouting) {
            if ($parsedUrl === false || preg_match('/%(?![a-f0-9]{2})|%2f|%5c/i', $path)) {
                throw new RouteNotFoundException();
            }
            $path = rawurldecode($path);
            if (preg_match('~[\x00-\x1f\x7f\\\\]|(?:^|/)\.{1,2}(?:/|$)~', $path)) {
                throw new RouteNotFoundException();
            }
        }
        $uri = '/' . trim((string) $path, '/');
        $method = strtoupper($method);

        if (!$this->strictRouting && !isset($this->routes[$method])) {
            throw new MethodNotAllowedException("HTTP method {$method} is not supported.");
        }

        foreach ($this->routes[$method] ?? [] as $route) {
            $params = $this->match($route, $uri);
            if ($params !== null) {
                return $this->execute($route['handler'], array_values($route['middlewares']), $params);
            }
        }

        if (!$this->strictRouting) {
            throw new RouteNotFoundException("Route '{$uri}' not found for method '{$method}'.");
        }
        $allowed = $this->allowedMethods($uri, $method);
        if ($allowed !== []) {
            throw new MethodNotAllowedException("Method not allowed.", allowedMethods: $allowed);
        }
        throw new RouteNotFoundException();
    }

    /**
     * @param array{regex: string, arguments: ?RouteArguments} $route
     * @return array<string, string|int|float>|null
     */
    private function match(array $route, string $uri): ?array
    {
        if (!preg_match($route['regex'], $uri, $matches)) {
            return null;
        }
        if ($route['arguments'] !== null) {
            return $route['arguments']->bind($matches);
        }
        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    /** @return list<string> */
    private function allowedMethods(string $uri, string $method): array
    {
        // Only scan other verbs after a miss. Do not resolve or run handlers.
        $allowed = [];
        foreach ($this->routes as $verb => $routes) {
            if ($verb === $method) {
                continue;
            }
            foreach ($routes as $route) {
                if ($this->match($route, $uri) !== null) {
                    $allowed[] = $verb;
                    break;
                }
            }
        }
        return $allowed;
    }

    /**
     * @param mixed $handler
     * @param array<int, string> $middlewares
     * @param array<string, mixed> $params
     */
    public function execute(mixed $handler, array $middlewares, array $params): mixed
    {
        $controllerAction = function ($request) use ($handler, $params) {
            $processedParams = $this->strictRouting ? $params : array_map(
                fn($v) => is_numeric($v) ? $v + 0 : $v,
                $params
            );

            if (is_array($handler) && is_string($handler[0])) {
                [$className, $method] = $handler;

                $instance = $this->resolveController($className);

                return $instance->{$method}(...$processedParams);
            }

            return $handler(...$processedParams);
        };

        return $this->pipeline->execute($_SERVER, $middlewares, $controllerAction);
    }

    /**
     * Sets a custom service resolver (DI Container).
     * This allows the router to delegate controller instantiation to an external container.
     */
    public function setResolver(\Closure $resolver): void
    {
        $this->resolver = $resolver;
    }

    /**
     * Resolves the controller instance.
     */
    private function resolveController(string $controllerClass): object
    {
        if ($this->resolver) {
            return ($this->resolver)($controllerClass);
        }

        if (!class_exists($controllerClass)) {
            throw new ControllerNotFoundException("Controller class [{$controllerClass}] not found.");
        }

        return new $controllerClass();
    }
}
