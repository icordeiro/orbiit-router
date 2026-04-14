<?php

namespace App\Controllers;

use Orbiit\Router\Attributes\Route;
use Orbiit\Router\Enums\Method;

class UserController
{
    #[Route('/user/{id}', Method::GET)]
    public function show(string $id): void
    {
        echo "<h1>User Profile</h1>";
        echo "Displaying data for User ID: " . htmlspecialchars($id);
    }

    #[Route('/user/{id}/edit', Method::POST)]
    public function update(string $id): void
    {
        echo "Updating user " . $id;
    }
}