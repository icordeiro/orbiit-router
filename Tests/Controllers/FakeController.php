<?php

namespace Orbiit\Tests\Controllers;

use Orbiit\Router\Attributes\{Route, Group};
use Orbiit\Router\Enums\Method;

#[Group(prefix: '/admin', middlewares: ['FakeMiddleware'])]
class FakeController
{
    #[Route(path: '/dashboard', method: Method::GET, name: 'admin.home')]
    public function index(): string { return 'hello'; }

    #[Route(path: '/user/{id}', method: Method::GET, name: 'user.show')]
    public function show(int $id): string { return "user {$id}"; }
}