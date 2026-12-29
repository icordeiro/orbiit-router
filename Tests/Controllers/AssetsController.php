<?php

declare(strict_types=1);

namespace Orbiit\Tests\Controllers;

use Orbiit\Router\Attributes\{Group, Route};
use Orbiit\Router\Enums\Method;

#[Group('/api')]
final class AssetsController
{
    #[Route('/', name: 'root')]
    public function index(): string
    {
        return 'root';
    }

    #[Route('/health', name: 'health')]
    public function check(): string
    {
        return 'ok';
    }

    #[Route('/tags/{tag}', name: 'tag')]
    public function tag(string $tag): string
    {
        return $tag;
    }

    #[Route('/assets/{id}', name: 'asset')]
    #[Route('/assets/{id}', Method::DELETE)]
    public function asset(int $id): int
    {
        return $id;
    }

    #[Route('/units/{unit}/assets/{id}')]
    public function pair(int $id, string $unit): string
    {
        return $unit . ':' . $id;
    }

    #[Route('/weights/{weight}')]
    public function weight(float $weight): float
    {
        return $weight;
    }

    #[Route('/codes/{code}')]
    public function code(mixed $code): mixed
    {
        return $code;
    }
}
