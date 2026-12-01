<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Comment;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketHistoryEntry;
use App\Modules\Ticket\Domain\TicketHistoryRepository;
use App\Modules\Ticket\Domain\TicketPolicy;
use App\Modules\Ticket\Domain\TicketRepository;
use App\Modules\Ticket\Domain\TicketStatus;

/**
 * Caso de uso: comentar em um chamado.
 *
 * Regras de negócio automáticas:
 * - Comentário do cliente  -> estado 'waiting_customer' (se aplicável).
 * - Comentário de analista -> estado 'in_progress' quando estava aguardando cliente.
 */
final class CommentTicketUseCase
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly TicketHistoryRepository $history,
        private readonly CustomerRepository $customers,
        private readonly TicketPolicy $policy,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, CommentTicketRequestDto $dto, AuthenticatedUser $actor): array
    {
        $ticket = $this->tickets->findById($id);

        if ($ticket === null) {
            throw new NotFoundException('Chamado não encontrado.');
        }

        $ownerCustomerId = $actor->role === 'customer' ? $this->customers->findByUserId($actor->id)?->getId() : null;

        if (!$this->policy->canAccess($ticket, $actor, $ownerCustomerId)) {
            throw new ForbiddenException('Você não tem acesso a este chamado.');
        }

        if ($ticket->isClosed()) {
            throw new ConflictException('Chamado fechado não aceita novos comentários.');
        }

        $this->history->record(TicketHistoryEntry::record(
            $id,
            $actor->id,
            TicketHistoryAction::COMMENTED,
            $dto->content,
            new \DateTimeImmutable(),
        ));

        $this->applyAutomaticTransition($ticket, $actor);

        $this->audit->log($actor->id, 'ticket.comment', 'ticket', (string) $id);

        return $this->tickets->fetchDetail($id) ?? $ticket->toArray();
    }

    private function applyAutomaticTransition(\App\Modules\Ticket\Domain\Ticket $ticket, AuthenticatedUser $actor): void
    {
        $current = $ticket->getStatus();
        $target  = null;

        if ($actor->role === 'customer' && $current !== TicketStatus::WAITING_CUSTOMER) {
            $target = TicketStatus::WAITING_CUSTOMER;
        } elseif (in_array($actor->role, ['admin', 'analyst'], true) && $current === TicketStatus::WAITING_CUSTOMER) {
            $target = TicketStatus::IN_PROGRESS;
        }

        if ($target === null || !$current->canTransitionTo($target)) {
            return;
        }

        $ticket->changeStatus($target);
        $this->tickets->update($ticket);

        $this->history->record(TicketHistoryEntry::record(
            $ticket->getId(),
            $actor->id,
            TicketHistoryAction::STATUS_CHANGED,
            "Status alterado para \"{$target->label()}\".",
            new \DateTimeImmutable(),
        ));
    }
}