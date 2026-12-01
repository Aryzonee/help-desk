<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Create;

use App\Modules\User\Domain\UserRole;

final class CreateUserRequestDto
{
    private function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
        public readonly UserRole $role,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) ($data['name'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            password: (string) ($data['password'] ?? ''),
            role: isset($data['role']) && in_array($data['role'], UserRole::values(), true)
                ? UserRole::from((string) $data['role'])
                : UserRole::ANALYST,
        );
    }
}