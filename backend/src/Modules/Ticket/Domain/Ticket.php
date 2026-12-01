<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

use App\ApplicationBase\Exceptions\DomainException;

/**
 * Entidade de domínio: Chamado.
 * Encapsula as transições de estado e a abertura de um novo chamado.
 */
final class Ticket
{
    private function __construct(
        private readonly int $id,
        private readonly string $number,
        private string $subject,
        private string $description,
        private readonly int $customerId,
        private ?int $categoryId,
        private ?int $assignedTo,
        private readonly int $createdBy,
        private TicketStatus $status,
        private TicketPriority $priority,
        private ?\DateTimeImmutable $dueAt,
        private readonly \DateTimeImmutable $createdAt,
        private ?\DateTimeImmutable $closedAt,
    ) {
    }

    /**
     * Abre um novo chamado.
     */
    public static function open(
        string $number,
        string $subject,
        string $description,
        int $customerId,
        ?int $categoryId,
        TicketPriority $priority,
        int $createdBy,
        ?\DateTimeImmutable $dueAt = null,
    ): self {
        if ($subject === '' || $description === '') {
            throw new DomainException('Assunto e descrição são obrigatórios.');
        }

        return new self(
            id: 0,
            number: $number,
            subject: $subject,
            description: $description,
            customerId: $customerId,
            categoryId: $categoryId,
            assignedTo: null,
            createdBy: $createdBy,
            status: TicketStatus::OPEN,
            priority: $priority,
            dueAt: $dueAt,
            createdAt: new \DateTimeImmutable(),
            closedAt: null,
        );
    }

    /** @param array<string, mixed> $state */
    public static function fromState(array $state): self
    {
        return new self(
            (int) $state['id'],
            (string) $state['number'],
            (string) $state['subject'],
            (string) $state['description'],
            (int) $state['customer_id'],
            isset($state['category_id']) && $state['category_id'] !== null ? (int) $state['category_id'] : null,
            isset($state['assigned_to']) && $state['assigned_to'] !== null ? (int) $state['assigned_to'] : null,
            (int) $state['created_by'],
            TicketStatus::from((string) $state['status']),
            TicketPriority::from((string) $state['priority']),
            isset($state['due_at']) && $state['due_at'] !== null ? new \DateTimeImmutable((string) $state['due_at']) : null,
            new \DateTimeImmutable((string) $state['created_at']),
            isset($state['closed_at']) && $state['closed_at'] !== null ? new \DateTimeImmutable((string) $state['closed_at']) : null,
        );
    }

    /**
     * Lança DomainException se a transição não for permitida.
     */
    public function changeStatus(TicketStatus $newStatus): void
    {
        if (!$this->status->canTransitionTo($newStatus)) {
            throw new DomainException(
                sprintf('Transição inválida de "%s" para "%s".', $this->status->label(), $newStatus->label()),
            );
        }

        $this->status = $newStatus;

        if ($newStatus === TicketStatus::CLOSED) {
            $this->closedAt = new \DateTimeImmutable();
        } elseif ($newStatus === TicketStatus::OPEN) {
            $this->closedAt = null;
        }
    }

    public function assign(?int $analystUserId): void
    {
        $this->assignedTo = $analystUserId;
    }

    public function updateDetails(string $subject, string $description, ?int $categoryId, TicketPriority $priority, ?\DateTimeImmutable $dueAt): void
    {
        $this->subject     = $subject;
        $this->description = $description;
        $this->categoryId  = $categoryId;
        $this->priority    = $priority;
        $this->dueAt       = $dueAt;
    }

    public function isOwnedByCustomer(int $customerId): bool
    {
        return $this->customerId === $customerId;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function getCategoryId(): ?int
    {
        return $this->categoryId;
    }

    public function getAssignedTo(): ?int
    {
        return $this->assignedTo;
    }

    public function getCreatedBy(): int
    {
        return $this->createdBy;
    }

    public function getStatus(): TicketStatus
    {
        return $this->status;
    }

    public function getPriority(): TicketPriority
    {
        return $this->priority;
    }

    public function getDueAt(): ?\DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isClosed(): bool
    {
        return $this->status === TicketStatus::CLOSED;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'number'      => $this->number,
            'subject'     => $this->subject,
            'description' => $this->description,
            'customer_id' => $this->customerId,
            'category_id' => $this->categoryId,
            'assigned_to' => $this->assignedTo,
            'created_by'  => $this->createdBy,
            'status'      => $this->status->value,
            'status_label'=> $this->status->label(),
            'priority'    => $this->priority->value,
            'priority_label' => $this->priority->label(),
            'due_at'      => $this->dueAt?->format('Y-m-d H:i:s'),
            'closed_at'   => $this->closedAt?->format('Y-m-d H:i:s'),
            'created_at'  => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}