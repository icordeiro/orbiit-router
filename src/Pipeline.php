<?php

declare(strict_types=1);

namespace Orbiit\Router;

use Orbiit\Router\Contracts\MiddlewareInterface;
use Orbiit\Router\Exceptions\ControllerNotFoundException;
use Orbiit\Router\Exceptions\MiddlewareException;

/**
 * Middleware Pipeline
 *
 * Responsible for sequential execution of middlewares before 
 * reaching the final controller handler using a recursive onion-like structure.
 *
 * @package Orbiit\Router
 * @author icordeiro <github.com/icordeiro>
 */
class Pipeline
{
/**
     * Executes the chain of middlewares and finally the controller handler.
     *
     * @param mixed $request The incoming request.
     * @param array<int, string|MiddlewareInterface> $middlewares
     * @param callable $core The final handler (controller action).
     * @return mixed The final response.
     * @throws MiddlewareException If a middleware is invalid or not found.
     */
    public function execute(mixed $request, array $middlewares, callable $core): mixed
    {
        // We go through the middlewares in reverse order to build the chain from the inside out.
        $pipeline = array_reduce(
            array_reverse($middlewares),
            function ($next, $middleware) {
                return function ($request) use ($next, $middleware) {
                    $instance = $this->resolveMiddleware($middleware);
                    return $instance->handle($request, $next);
                };
            },
            $core
        );

        return $pipeline($request);
    }

    /**
     * Resolves a middleware string or instance into a MiddlewareInterface.
     *
     * @param string|MiddlewareInterface $middleware
     * @return MiddlewareInterface
     * @throws MiddlewareException
     */
    private function resolveMiddleware(string|MiddlewareInterface $middleware): MiddlewareInterface
    {
        if ($middleware instanceof MiddlewareInterface) {
            return $middleware;
        }

        if (class_exists($middleware)) {
            $instance = new $middleware();

            if ($instance instanceof MiddlewareInterface) {
                return $instance;
            }

            // Fix: Clear and technical message in English
            throw new MiddlewareException("Middleware [{$middleware}] must implement MiddlewareInterface.");
        }

        // Fix: Clear message for missing class
        throw new MiddlewareException("Middleware class [{$middleware}] not found.");
    }
}
