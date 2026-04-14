<?php

declare(strict_types=1);

namespace Orbiit\Router\Exceptions;

/**
 * Exception thrown when the URI exists but does not support the HTTP verb used.
 */
class MethodNotAllowedException extends RouterException 
{
    /** @var int */
    protected $code = 405;
}