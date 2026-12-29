<?php

declare(strict_types=1);

namespace App\Controllers;

use Orbiit\Router\Attributes\Route;

final class UserController
{
    /** @return array{id: string} */
    #[Route('/user/{id}', name: 'user.show')]
    public function show(string $id): array
    {
        return ['id' => $id];
    }
}
