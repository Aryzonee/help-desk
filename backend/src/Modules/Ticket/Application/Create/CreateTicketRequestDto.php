<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Create;

use App\Modules\Ticket\Domain\TicketPriority;

final class CreateTicketRequestDto
{
    private function __construct(
        public readonly string $subject,
        public readonly string $description,
        public readonly ?int $customerId,
        public readonly ?int $categoryId,
        public readonly TicketPriority $priority,
        public readonly ?\DateTimeImmutable $dueAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            subject: (string) ($data['subject'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            customerId: isset($data['customer_id']) && $data['customer_id'] !== '' ? (int) $data['customer_id'] : null,
            categoryId: isset($data['category_id']) && $data['category_id'] !== '' ? (int) $data['category_id'] : null,
            priority: isset($data['priority']) && in_array($data['priority'], TicketPriority::values(), true)
                ? TicketPriority::from((string) $data['priority'])
                : TicketPriority::MEDIUM,
            dueAt: isset($data['due_at']) && $data['due_at'] !== ''
                ? new \DateTimeImmutable((string) $data['due_at'])
                : null,
        );
    }
}