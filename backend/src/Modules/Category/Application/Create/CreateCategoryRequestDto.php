<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Create;

final class CreateCategoryRequestDto
{
    private function __construct(
        public readonly string $name,
        public readonly ?string $description,
        public readonly ?int $parentId,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) ($data['name'] ?? ''),
            description: isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null,
            parentId: isset($data['parent_id']) && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null,
        );
    }
}