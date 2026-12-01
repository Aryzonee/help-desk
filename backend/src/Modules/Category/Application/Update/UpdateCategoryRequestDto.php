<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Update;

final class UpdateCategoryRequestDto
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $description,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, int $id): self
    {
        return new self(
            id: $id,
            name: (string) ($data['name'] ?? ''),
            description: isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null,
        );
    }
}