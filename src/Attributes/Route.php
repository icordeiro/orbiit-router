<?php
declare(strict_types=1);

namespace Orbiit\Router\Attributes;

use Attribute;
use Orbiit\Router\Enums\Method;

/**
 * Attribute Route
 * * Defines a specific route for a controller method. This attribute allows 
 * mapping a URL path and HTTP method directly to the handler logic.
 * * It supports repeatable usage, meaning a single method can handle 
 * multiple routes or different HTTP verbs.
 * * @package Orbiit\Router\Attributes
 * @author icordeiro <github.com/icordeiro>
 * @version 1.0.0 (PHP 8.5+)
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Route
{
    /**
     * @param string $path The route path (e.g., "/user/{id}").
     * @param Method $method The HTTP verb using the Method Enum. Default is GET.
     * @param string|null $name An optional unique name for the route (useful for URL generation).
     * @param array<int, string> $middlewares Middlewares specific to this route.
     */
    public function __construct(
        public string $path,
        public Method $method = Method::GET,
        public ?string $name = null,
        public array $middlewares = []
    ) {
        $this->path = '/' . trim($this->path, '/');
    }
}