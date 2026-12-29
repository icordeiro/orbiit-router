<?php

declare(strict_types=1);

namespace Orbiit\Router;

use LogicException;
use ReflectionMethod;
use ReflectionNamedType;

/** @internal Compiled once for each route in strict mode. */
final readonly class RouteArguments
{
    /** @param array<string, string> $types */
    private function __construct(private array $types)
    {
    }

    public static function compile(string $path, ReflectionMethod $action): self
    {
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]{0,31})\}/', $path, $matches);
        $names = $matches[1];
        $literal = str_replace($matches[0], '', $path);

        if (strpbrk($literal, '{}') !== false || count(array_unique($names)) !== count($names)) {
            throw new LogicException("Invalid or duplicate placeholder in '$path'.");
        }

        $types = [];
        foreach ($action->getParameters() as $parameter) {
            $name = $parameter->getName();
            if (!in_array($name, $names, true)) {
                if (!$parameter->isOptional()) {
                    throw new LogicException("Missing placeholder for '$name' in '$path'.");
                }
                continue;
            }

            $type = $parameter->getType();
            $kind = $type instanceof ReflectionNamedType ? $type->getName() : null;
            if ($type === null) {
                $kind = 'string';
            }
            if ($kind === null || !in_array($kind, ['string', 'mixed', 'int', 'float'], true)
                || $parameter->isPassedByReference() || $parameter->isVariadic()) {
                throw new LogicException("Unsupported parameter '$name' in '$path'.");
            }
            $types[$name] = $kind;
        }
        if (count($types) !== count($names)) {
            throw new LogicException("Placeholder without matching argument in '$path'.");
        }

        return new self($types);
    }

    /**
     * Return null on conversion failure so other routes may still match.
     * @param array<int|string, string> $captures
     * @return array<string, int|float|string>|null
     */
    public function bind(array $captures): ?array
    {
        $values = [];
        foreach ($this->types as $name => $kind) {
            $value = $captures[$name];
            if ($kind === 'int') {
                if (!preg_match('/^-?(?:0|[1-9][0-9]*)$/D', $value)) {
                    return null;
                }
                $value = filter_var($value, FILTER_VALIDATE_INT);
                if ($value === false) {
                    return null;
                }
            } elseif ($kind === 'float') {
                if (!is_numeric($value) || !is_finite((float) $value)) {
                    return null;
                }
                $value = (float) $value;
            }
            $values[$name] = $value;
        }
        return $values;
    }
}
