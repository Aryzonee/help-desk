<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Create;

final class CreateCustomerRequestDto
{
    private function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $document,
        public readonly ?string $phone,
        public readonly ?string $password,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $document = preg_replace('/\D/', '', (string) ($data['document'] ?? '')) ?? '';

        return new self(
            name: (string) ($data['name'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            document: $document,
            phone: isset($data['phone']) && $data['phone'] !== '' ? (string) $data['phone'] : null,
            password: isset($data['password']) && $data['password'] !== '' ? (string) $data['password'] : null,
        );
    }
}