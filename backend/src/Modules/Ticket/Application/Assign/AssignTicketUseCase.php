<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Assign;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketHistoryEntry;
use App\Modules\Ticket\Domain\TicketHistoryRepository;
use App\Modules\Ticket\Domain\TicketRepository;
use App\Modules\User\Domain\UserRepository;
use App\Modules\User\Domain\UserRole;

/**
 * Caso de uso: atribuir chamado a um analista.
 */
final class AssignTicketUseCase
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly TicketHistoryRepository $history,
        private readonly UserRepository $users,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, AssignTicketRequestDto $dto, AuthenticatedUser $actor): array
    {
        $ticket = $this->tickets->findById($id);

        if ($ticket === null) {
            throw new NotFoundException('Chamado não encontrado.');
        }

        if ($ticket->isClosed()) {
            throw new ConflictException('Chamado fechado não pode ser atribuído.');
        }

        $analyst = $this->users->findById($dto->analystId);

        if ($analyst === null || !$analyst->getRole()->isAnalyst() || !$analyst->isActive()) {
            throw new ConflictException('O usuário informado deve ser um analista ativo.');
        }

        $ticket->assign($analyst->getId());
        $this->tickets->update($ticket);

        $this->history->record(TicketHistoryEntry::record(
            $id,
            $actor->id,
            TicketHistoryAction::ASSIGNED,
            "Chamado atribuído a {$analyst->getName()}.",
            new \DateTimeImmutable(),
        ));

        $this->audit->log($actor->id, 'ticket.assign', 'ticket', (string) $id, ['analyst_id' => $analyst->getId()]);

        return $this->tickets->fetchDetail($id) ?? $ticket->toArray();
    }
}