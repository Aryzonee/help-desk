<?php

declare(strict_types=1);

namespace App\Modules\User\Domain;

/**
 * Critérios de busca de usuários (busca + paginação).
 */
final class UserSearchCriteria
{
    public function __construct(
        public readonly ?string $q,
        public readonly ?UserRole $role,
        public readonly ?bool $isActive,
        public readonly int $page,
        public readonly int $perPage,
    ) {
    }

    /** @param array<string, mixed> $query */
    public static function fromQuery(array $query): self
    {
        $role = isset($query['role']) && in_array($query['role'], UserRole::values(), true)
            ? UserRole::from((string) $query['role'])
            : null;

        return new self(
            q: isset($query['q']) && $query['q'] !== '' ? (string) $query['q'] : null,
            role: $role,
            isActive: isset($query['is_active']) ? filter_var($query['is_active'], FILTER_VALIDATE_BOOL) : null,
            page: max(1, (int) ($query['page'] ?? 1)),
            perPage: min(100, max(1, (int) ($query['per_page'] ?? 15))),
        );
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}