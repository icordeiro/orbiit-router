<?php

declare(strict_types=1);

namespace Orbiit\Router\Exceptions;

/**
 * Exception thrown when the specified controller class does not exist.
 * * Usually indicates a typo in the #[Route] or #[Group] attribute
 * or a missing file in the defined namespace.
 */
class ControllerNotFoundException extends RouterException 
{
    /** @var int */
    protected $code = 500;

    public function __construct(string $controller = "", int $code = 500, ?\Throwable $previous = null)
    {
        $message = $controller 
            ? "Controller class '{$controller}' not found." 
            : "The requested controller class was not found.";
            
        parent::__construct($message, $code, $previous);
    }
}