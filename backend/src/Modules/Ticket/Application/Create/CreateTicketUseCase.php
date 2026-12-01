<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Create;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\CategoryRepository;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketHistoryEntry;
use App\Modules\Ticket\Domain\TicketHistoryRepository;
use App\Modules\Ticket\Domain\TicketRepository;

/**
 * Caso de uso: abrir um novo chamado.
 *
 * Regras:
 * - Cliente só abre chamado para o próprio customer.
 * - Admin/analista podem abrir para qualquer customer.
 */
final class CreateTicketUseCase
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly TicketHistoryRepository $history,
        private readonly CustomerRepository $customers,
        private readonly CategoryRepository $categories,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(CreateTicketRequestDto $dto, AuthenticatedUser $actor): array
    {
        $customerId = $dto->customerId;

        if ($actor->role === 'customer') {
            $customer = $this->customers->findByUserId($actor->id);
            if ($customer === null) {
                throw new ForbiddenException('Nenhum registro de cliente vinculado ao seu usuário.');
            }
            $customerId = $customer->getId();
        }

        if ($customerId === null) {
            throw new NotFoundException('Cliente não informado.');
        }

        $customer = $this->customers->findById($customerId);
        if ($customer === null || !$customer->isActive()) {
            throw new NotFoundException('Cliente não encontrado ou inativo.');
        }

        if ($dto->categoryId !== null) {
            $category = $this->categories->findById($dto->categoryId);
            if ($category === null || !$category->isActive()) {
                throw new NotFoundException('Categoria não encontrada ou inativa.');
            }
        }

        $number = $this->tickets->nextNumber();

        $ticket = Ticket::open(
            number: $number,
            subject: $dto->subject,
            description: $dto->description,
            customerId: $customerId,
            categoryId: $dto->categoryId,
            priority: $dto->priority,
            createdBy: $actor->id,
            dueAt: $dto->dueAt,
        );

        $ticketId = $this->tickets->save($ticket);

        $this->history->record(TicketHistoryEntry::record(
            $ticketId,
            $actor->id,
            TicketHistoryAction::CREATED,
            "Chamado aberto: {$ticket->getSubject()}",
            new \DateTimeImmutable(),
        ));

        $this->audit->log($actor->id, 'ticket.create', 'ticket', (string) $ticketId, ['number' => $number]);

        $detail = $this->tickets->fetchDetail($ticketId);

        return $detail ?? $ticket->toArray();
    }
}