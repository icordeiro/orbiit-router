<?php

declare(strict_types=1);

namespace Orbiit\Router\Exceptions;

/**
 * Exception thrown when a middleware blocks the request.
 */
class ForbiddenException extends RouterException 
{
    /** @var string */
    protected $message = "Access denied by middleware.";
    
    /** @var int */
    protected $code = 403;
}