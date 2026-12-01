<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\GetById;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryRepository;
use App\Modules\Ticket\Domain\TicketPolicy;
use App\Modules\Ticket\Domain\TicketRepository;

/**
 * Caso de uso: detalhe do chamado (dados + histórico).
 */
final class GetTicketUseCase
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly TicketHistoryRepository $history,
        private readonly CustomerRepository $customers,
        private readonly TicketPolicy $policy,
    ) {
    }

    /** @return array<string, mixed> */
    public function execute(int $id, AuthenticatedUser $actor): array
    {
        $ticket = $this->tickets->findById($id);

        if ($ticket === null) {
            throw new NotFoundException('Chamado não encontrado.');
        }

        $ownerCustomerId = null;
        if ($actor->role === 'customer') {
            $ownerCustomerId = $this->customers->findByUserId($actor->id)?->getId();
        }

        if (!$this->policy->canAccess($ticket, $actor, $ownerCustomerId)) {
            throw new ForbiddenException('Você não tem acesso a este chamado.');
        }

        // fetchDetail traz os nomes (joins); toArray completa com os labels de status/prioridade
        $detail = ($this->tickets->fetchDetail($id) ?? []) + $ticket->toArray();

        $historyEntries = $this->history->findByTicketId($id);

        return [
            'ticket'  => $detail,
            'history' => array_map(static fn ($entry) => $entry->toArray(), $historyEntries),
        ];
    }
}