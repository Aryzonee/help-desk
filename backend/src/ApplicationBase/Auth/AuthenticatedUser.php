<?php

declare(strict_types=1);

namespace App\ApplicationBase\Auth;

/**
 * Usuário autenticado, derivado dos claims do JWT validado.
 * É anexado à Request pelo AuthMiddleware e consumido pelos controllers/use cases.
 */
final class AuthenticatedUser
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
    ) {
    }

    /**
     * @param array<string, mixed> $claims
     */
    public static function fromClaims(array $claims): self
    {
        return new self(
            (int) $claims['sub'],
            (string) ($claims['name'] ?? ''),
            (string) ($claims['email'] ?? ''),
            (string) ($claims['role'] ?? ''),
        );
    }
}