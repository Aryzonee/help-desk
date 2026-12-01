<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Update;

use App\Modules\User\Domain\UserRole;

final class UpdateUserRequestDto
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $password,
        public readonly UserRole $role,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, int $id): self
    {
        return new self(
            id: $id,
            name: (string) ($data['name'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            password: isset($data['password']) && $data['password'] !== '' ? (string) $data['password'] : null,
            role: isset($data['role']) && in_array($data['role'], UserRole::values(), true)
                ? UserRole::from((string) $data['role'])
                : UserRole::ANALYST,
        );
    }
}