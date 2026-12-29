<?php

declare(strict_types=1);

namespace Orbiit\Router\Exceptions;

class MethodNotAllowedException extends RouterException
{
    /** @param list<string> $allowedMethods */
    public function __construct(
        string $message = '',
        int $code = 405,
        ?\Throwable $previous = null,
        private readonly array $allowedMethods = [],
    ) {
        parent::__construct($message, $code, $previous);
    }

    /** @return list<string> */
    public function getAllowedMethods(): array
    {
        return $this->allowedMethods;
    }
}
