<?php

declare(strict_types=1);

namespace Orbiit\Router\Exceptions;

use Exception;

/**
 * Base Exception for Orbiit Router.
 * All router-related exceptions should extend this class.
 */
abstract class RouterException extends Exception {}