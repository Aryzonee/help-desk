<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Download;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Attachment\Domain\AttachmentRepository;
use App\Modules\Attachment\Infra\LocalFileStorage;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Ticket\Domain\TicketPolicy;
use App\Modules\Ticket\Domain\TicketRepository;

/**
 * Caso de uso: baixar anexo (conteúdo + metadados).
 */
final class DownloadAttachmentUseCase
{
    public function __construct(
        private readonly AttachmentRepository $attachments,
        private readonly TicketRepository $tickets,
        private readonly CustomerRepository $customers,
        private readonly TicketPolicy $policy,
        private readonly LocalFileStorage $storage,
    ) {
    }

    /** @return array{file_name: string, mime_type: string, contents: string} */
    public function execute(int $id, AuthenticatedUser $actor): array
    {
        $attachment = $this->attachments->findById($id);

        if ($attachment === null) {
            throw new NotFoundException('Anexo não encontrado.');
        }

        $ticket = $this->tickets->findById($attachment->getTicketId());

        if ($ticket === null) {
            throw new NotFoundException('Chamado não encontrado.');
        }

        $ownerCustomerId = $actor->role === 'customer' ? $this->customers->findByUserId($actor->id)?->getId() : null;

        if (!$this->policy->canAccess($ticket, $actor, $ownerCustomerId)) {
            throw new ForbiddenException('Você não tem acesso a este anexo.');
        }

        return [
            'file_name' => $attachment->getOriginalName(),
            'mime_type' => $attachment->getMimeType(),
            'contents'  => $this->storage->read($attachment->getStorageName()),
        ];
    }
}