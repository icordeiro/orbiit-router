<?php

declare(strict_types=1);

namespace Orbiit\Router\Attributes;

use Attribute;

/**
 * Attribute Group
 * * Used to group multiple routes within a single Controller class.
 * It allows defining a common URL prefix and a set of middlewares 
 * that will be applied to all routes defined in the class.
 * * @package Orbiit\Router\Attributes
 * @author icordeiro <github.com/icordeiro>
 * @version 1.0.0 (PHP 8.5+)
 */
#[Attribute(Attribute::TARGET_CLASS)]
class Group
{
    /**
     * @param string $prefix The common URL prefix for all routes in the controller (e.g., "/admin").
     * @param array<int, string> $middlewares List of middleware class names or aliases to apply to the group.
     */
    public function __construct(
        public string $prefix = '',
        public array $middlewares = []
    ) {
        $this->prefix = '/' . trim($this->prefix, '/');

        if ($this->prefix === '/') {
            $this->prefix = '';
        }
    }
}