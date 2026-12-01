<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

/**
 * Critérios para a busca avançada de chamados (filtros + paginação).
 */
final class TicketSearchCriteria
{
    public function __construct(
        public readonly ?string $q,
        public readonly ?TicketStatus $status,
        public readonly ?TicketPriority $priority,
        public readonly ?int $categoryId,
        public readonly ?int $customerId,
        public readonly ?int $assignedTo,
        public readonly ?\DateTimeImmutable $dateFrom,
        public readonly ?\DateTimeImmutable $dateTo,
        public readonly int $page,
        public readonly int $perPage,
    ) {
    }

    /** @param array<string, mixed> $query */
    public static function fromQuery(array $query): self
    {
        return new self(
            q: isset($query['q']) && $query['q'] !== '' ? (string) $query['q'] : null,
            status: isset($query['status']) && in_array($query['status'], TicketStatus::values(), true)
                ? TicketStatus::from((string) $query['status'])
                : null,
            priority: isset($query['priority']) && in_array($query['priority'], TicketPriority::values(), true)
                ? TicketPriority::from((string) $query['priority'])
                : null,
            categoryId: isset($query['category_id']) && $query['category_id'] !== '' ? (int) $query['category_id'] : null,
            customerId: isset($query['customer_id']) && $query['customer_id'] !== '' ? (int) $query['customer_id'] : null,
            assignedTo: isset($query['assigned_to']) && $query['assigned_to'] !== '' ? (int) $query['assigned_to'] : null,
            dateFrom: isset($query['date_from']) && $query['date_from'] !== '' ? new \DateTimeImmutable((string) $query['date_from']) : null,
            dateTo: isset($query['date_to']) && $query['date_to'] !== '' ? new \DateTimeImmutable((string) $query['date_to']) : null,
            page: max(1, (int) ($query['page'] ?? 1)),
            perPage: min(100, max(1, (int) ($query['per_page'] ?? 15))),
        );
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}