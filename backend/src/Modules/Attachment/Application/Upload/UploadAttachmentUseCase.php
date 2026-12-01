<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Upload;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\ApplicationBase\Exceptions\ValidationException;
use App\Modules\Attachment\Domain\Attachment;
use App\Modules\Attachment\Domain\AttachmentRepository;
use App\Modules\Attachment\Infra\LocalFileStorage;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketHistoryEntry;
use App\Modules\Ticket\Domain\TicketHistoryRepository;
use App\Modules\Ticket\Domain\TicketPolicy;
use App\Modules\Ticket\Domain\TicketRepository;

/**
 * Caso de uso: upload de anexo em um chamado.
 * A validação de acesso (policy) é aplicada antes de gravar qualquer coisa.
 */
final class UploadAttachmentUseCase
{
    public function __construct(
        private readonly AttachmentRepository $attachments,
        private readonly TicketRepository $tickets,
        private readonly TicketHistoryRepository $history,
        private readonly CustomerRepository $customers,
        private readonly TicketPolicy $policy,
        private readonly LocalFileStorage $storage,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(UploadAttachmentRequestDto $dto, AuthenticatedUser $actor): Attachment
    {
        if ($dto->file === null) {
            throw new ValidationException(['file' => 'Arquivo não enviado (campo "file").']);
        }

        $ticket = $this->tickets->findById($dto->ticketId);

        if ($ticket === null) {
            throw new NotFoundException('Chamado não encontrado.');
        }

        $ownerCustomerId = $actor->role === 'customer' ? $this->customers->findByUserId($actor->id)?->getId() : null;

        if (!$this->policy->canAccess($ticket, $actor, $ownerCustomerId)) {
            throw new ForbiddenException('Você não tem acesso a este chamado.');
        }

        if ($ticket->isClosed()) {
            throw new ConflictException('Chamado fechado não aceita novos anexos.');
        }

        $stored = $this->storage->store($dto->file);

        $attachment = Attachment::create(
            ticketId: $ticket->getId(),
            uploaderId: $actor->id,
            originalName: $stored->originalName,
            storageName: $stored->storageName,
            mimeType: $stored->mimeType,
            sizeBytes: $stored->sizeBytes,
        );

        $id = $this->attachments->save($attachment);

        $this->history->record(TicketHistoryEntry::record(
            $ticket->getId(),
            $actor->id,
            TicketHistoryAction::ATTACHMENT_ADDED,
            "Anexo adicionado: {$stored->originalName}",
            new \DateTimeImmutable(),
        ));

        $this->audit->log($actor->id, 'attachment.upload', 'ticket', (string) $ticket->getId(), [
            'attachment_id' => $id,
            'name'          => $stored->originalName,
        ]);

        return $this->attachments->findById($id) ?? $attachment;
    }
}