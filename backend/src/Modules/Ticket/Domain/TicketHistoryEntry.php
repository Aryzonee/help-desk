<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

/**
 * Entidade de domínio: linha do histórico do chamado.
 */
final class TicketHistoryEntry
{
    private function __construct(
        public readonly int $ticketId,
        public readonly ?int $userId,
        public readonly ?string $userName,
        public readonly TicketHistoryAction $action,
        public readonly string $description,
        public readonly \DateTimeImmutable $createdAt,
    ) {
    }

    public static function record(
        int $ticketId,
        ?int $userId,
        TicketHistoryAction $action,
        string $description,
        \DateTimeImmutable $createdAt,
    ): self {
        return new self($ticketId, $userId, null, $action, $description, $createdAt);
    }

    /** @param array<string, mixed> $state */
    public static function fromState(array $state): self
    {
        return new self(
            (int) $state['ticket_id'],
            isset($state['user_id']) && $state['user_id'] !== null ? (int) $state['user_id'] : null,
            isset($state['user_name']) && $state['user_name'] !== null ? (string) $state['user_name'] : null,
            TicketHistoryAction::from((string) $state['action']),
            (string) $state['description'],
            new \DateTimeImmutable((string) $state['created_at']),
        );
    }

    public function toArray(): array
    {
        return [
            'ticket_id'   => $this->ticketId,
            'user_id'     => $this->userId,
            'user_name'   => $this->userName,
            'action'      => $this->action->value,
            'action_label'=> $this->action->label(),
            'description' => $this->description,
            'created_at'  => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}