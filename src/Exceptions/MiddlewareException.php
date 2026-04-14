<?php

namespace Orbiit\Router\Exceptions;

use Exception;

/**
 * Exception lançada quando um middleware não é encontrado 
 * ou não implementa a interface necessária.
 */
class MiddlewareException extends Exception
{
}