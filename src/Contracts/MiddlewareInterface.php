<?php

declare(strict_types=1);

namespace Orbiit\Router\Contracts;

/**
 * MiddlewareInterface
 *
 * Contract for creating route middlewares. Middlewares are executed
 * before the controller action to intercept and validate requests.
 *
 * @package Orbiit\Router\Contracts
 * @author icordeiro <github.com/icordeiro>
 */
interface MiddlewareInterface
{
    /**
     * Handle the incoming request.
     *
     * @param mixed $request The request object or data.
     * @param callable $next The next middleware or the controller action.
     * @return mixed The response generated (string, array, or object).
     */
    public function handle(mixed $request, callable $next): mixed;
}