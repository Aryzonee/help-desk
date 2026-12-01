<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Close;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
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
 * Caso de uso: fechar chamado (transição para CLOSED).
 */
final class CloseTicketUseCase
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly TicketHistoryRepository $history,
        private readonly CustomerRepository $customers,
        private readonly TicketPolicy $policy,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, AuthenticatedUser $actor): array
    {
        $ticket = $this->tickets->findById($id);

        if ($ticket === null) {
            throw new NotFoundException('Chamado não encontrado.');
        }

        $ownerCustomerId = $actor->role === 'customer' ? $this->customers->findByUserId($actor->id)?->getId() : null;

        if (!$this->policy->canClose($ticket, $actor, $ownerCustomerId)) {
            throw new ForbiddenException('Você não pode fechar este chamado.');
        }

        $ticket->changeStatus(TicketStatus::CLOSED);
        $this->tickets->update($ticket);

        $this->history->record(TicketHistoryEntry::record(
            $id,
            $actor->id,
            TicketHistoryAction::STATUS_CHANGED,
            'Chamado fechado.',
            new \DateTimeImmutable(),
        ));

        $this->audit->log($actor->id, 'ticket.close', 'ticket', (string) $id);

        return $this->tickets->fetchDetail($id) ?? $ticket->toArray();
    }
}