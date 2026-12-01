<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Update;

final class UpdateCustomerRequestDto
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, int $id): self
    {
        return new self(
            id: $id,
            name: (string) ($data['name'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            phone: isset($data['phone']) && $data['phone'] !== '' ? (string) $data['phone'] : null,
        );
    }
}