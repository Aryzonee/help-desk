<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Login;

/**
 * DTO de entrada do login.
 */
final class LoginRequestDto
{
    private function __construct(
        public readonly string $email,
        public readonly string $password,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['email'] ?? ''),
            (string) ($data['password'] ?? ''),
        );
    }
}