<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Update;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\CategoryRepository;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketHistoryEntry;
use App\Modules\Ticket\Domain\TicketHistoryRepository;
use App\Modules\Ticket\Domain\TicketPolicy;
use App\Modules\Ticket\Domain\TicketRepository;

/**
 * Caso de uso: atualizar dados do chamado.
 * Apenas admin/analista editam; clientes leem.
 */
final class UpdateTicketUseCase
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly TicketHistoryRepository $history,
        private readonly CustomerRepository $customers,
        private readonly CategoryRepository $categories,
        private readonly TicketPolicy $policy,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, UpdateTicketRequestDto $dto, AuthenticatedUser $actor): array
    {
        $ticket = $this->tickets->findById($id);

        if ($ticket === null) {
            throw new NotFoundException('Chamado não encontrado.');
        }

        if (!$this->policy->sameRole($actor->role, 'admin', 'analyst')) {
            throw new ForbiddenException('Somente admin/analista podem editar chamados.');
        }

        if ($ticket->isClosed()) {
            throw new ConflictException('Chamado fechado não pode ser editado.');
        }

        // só valida se a categoria mudou: chamado antigo com categoria desativada continua editável
        if ($dto->categoryId !== null && $dto->categoryId !== $ticket->getCategoryId()) {
            $category = $this->categories->findById($dto->categoryId);
            if ($category === null || !$category->isActive()) {
                throw new NotFoundException('Categoria não encontrada ou inativa.');
            }
        }

        $ticket->updateDetails($dto->subject, $dto->description, $dto->categoryId, $dto->priority, $dto->dueAt);
        $this->tickets->update($ticket);

        $this->history->record(TicketHistoryEntry::record(
            $id,
            $actor->id,
            TicketHistoryAction::UPDATED,
            'Chamado atualizado.',
            new \DateTimeImmutable(),
        ));

        $this->audit->log($actor->id, 'ticket.update', 'ticket', (string) $id);

        return $this->tickets->fetchDetail($id) ?? $ticket->toArray();
    }
}