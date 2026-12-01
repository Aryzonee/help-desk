<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\ListByTicket;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Attachment\Domain\AttachmentRepository;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Ticket\Domain\TicketPolicy;
use App\Modules\Ticket\Domain\TicketRepository;

/**
 * Caso de uso: listar anexos de um chamado.
 */
final class ListAttachmentsUseCase
{
    public function __construct(
        private readonly AttachmentRepository $attachments,
        private readonly TicketRepository $tickets,
        private readonly CustomerRepository $customers,
        private readonly TicketPolicy $policy,
    ) {
    }

    public function execute(int $ticketId, AuthenticatedUser $actor): array
    {
        $ticket = $this->tickets->findById($ticketId);

        if ($ticket === null) {
            throw new NotFoundException('Chamado não encontrado.');
        }

        $ownerCustomerId = $actor->role === 'customer' ? $this->customers->findByUserId($actor->id)?->getId() : null;

        if (!$this->policy->canAccess($ticket, $actor, $ownerCustomerId)) {
            throw new ForbiddenException('Você não tem acesso a este chamado.');
        }

        return array_map(
            static fn ($attachment) => $attachment->toArray(),
            $this->attachments->findByTicketId($ticketId),
        );
    }
}