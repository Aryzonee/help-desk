<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Upload;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\ApplicationBase\Exceptions\ValidationException;
use App\Modules\Attachment\Domain\Attachment;
use App\Modules\Attachment\Infra\LocalFileStorage;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketPolicy;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UploadedFileInterface;

class UploadController extends ControllerAbstract
{
    public function __construct(
        private readonly LocalFileStorage $storage,
        private readonly AuditLogger $audit,
    ) {
    }

    public function run(UploadDTO $dto): ResponseInterface
    {
        $actor = $this->getAuthUser();
        $file  = $this->request->getUploadedFiles()['file'] ?? null;

        if (!$file instanceof UploadedFileInterface) {
            throw new ValidationException(['file' => 'Arquivo não enviado (campo "file").']);
        }

        $ticket = Ticket::getById($dto->ticketId) ?? throw new NotFoundException('Chamado não encontrado.');

        if (!TicketPolicy::canAccess($ticket, $actor)) {
            throw new ForbiddenException('Você não tem acesso a este chamado.');
        }

        if ($ticket->isClosed()) {
            throw new ConflictException('Chamado fechado não aceita novos anexos.');
        }

        $stored = $this->storage->store($file);

        $attachment = Attachment::create(
            ticketId: $ticket->getId(),
            uploaderId: $actor->id,
            originalName: $stored->originalName,
            storageName: $stored->storageName,
            mimeType: $stored->mimeType,
            sizeBytes: $stored->sizeBytes,
        );
        $id = $attachment->save();

        Ticket::addHistory($ticket->getId(), $actor->id, TicketHistoryAction::ATTACHMENT_ADDED, "Anexo adicionado: {$stored->originalName}");
        $this->audit->log($actor->id, 'attachment.upload', 'ticket', (string) $ticket->getId(), [
            'attachment_id' => $id,
            'name'          => $stored->originalName,
        ]);

        return $this->replyRequest((Attachment::getById($id) ?? $attachment)->toArray(), 201);
    }
}
