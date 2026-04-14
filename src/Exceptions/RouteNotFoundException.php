<?php

declare(strict_types=1);

namespace Orbiit\Router\Exceptions;

/**
 * Exception thrown when no route matches the requested URI and Method.
 */
class RouteNotFoundException extends RouterException 
{
    /** @var string */
    protected $message = "The requested route was not found.";

    /** @var int */
    protected $code = 404;
}