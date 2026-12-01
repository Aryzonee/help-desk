<?php

declare(strict_types=1);

namespace App\Modules\Category\Domain;

/**
 * Entidade de domínio: Categoria de chamados (hierárquica).
 */
final class Category
{
    private function __construct(
        private readonly int $id,
        private string $name,
        private ?string $description,
        private readonly ?int $parentId,
        private readonly bool $isActive,
        private readonly \DateTimeImmutable $createdAt,
    ) {
    }

    public static function create(string $name, ?string $description, ?int $parentId): self
    {
        return new self(0, $name, $description, $parentId, true, new \DateTimeImmutable());
    }

    /** @param array<string, mixed> $state */
    public static function fromState(array $state): self
    {
        return new self(
            (int) $state['id'],
            (string) $state['name'],
            isset($state['description']) && $state['description'] !== null ? (string) $state['description'] : null,
            isset($state['parent_id']) && $state['parent_id'] !== null ? (int) $state['parent_id'] : null,
            (bool) $state['is_active'],
            new \DateTimeImmutable((string) $state['created_at']),
        );
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function changeDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getParentId(): ?int
    {
        return $this->parentId;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'parent_id'   => $this->parentId,
            'is_active'   => $this->isActive,
            'created_at'  => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}