<?php
declare(strict_types=1);

namespace Orbiit\Router\Enums;

/**
 * Represents the supported HTTP transport methods for the Orbiit Router.
 * * This Enum ensures only valid HTTP verbs are used in routes,
 * eliminating typos and facilitating static analysis.
 * * @package Orbiit\Router\Enums
 * @version 1.0.0 (PHP 8.5+)
 */
enum Method: string
{
    case GET = 'GET';
    case POST = 'POST';
    case PUT = 'PUT';
    case PATCH = 'PATCH';
    case DELETE = 'DELETE';
    case OPTIONS = 'OPTIONS';
    case HEAD = 'HEAD';

    /**
     * Checks if the current method allows a request body.
     * * @return bool Returns true for POST, PUT, and PATCH.
     */
    public function hasBody(): bool
    {
        return match ($this) {
            self::POST, self::PUT, self::PATCH => true,
            default => false,
        };
    }

    /**
     * Safely attempts to convert a raw string into an Enum case.
     * * @param string $method Ex: "GET", "post"
     * @return self|null
     */
    public static function tryFromSafe(string $method): ?self
    {
        return self::tryFrom(strtoupper(trim($method)));
    }
}