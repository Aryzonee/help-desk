<?php

declare(strict_types=1);

namespace App\ApplicationBase\Auth;

final class AuthenticatedUser
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
    ) {
    }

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