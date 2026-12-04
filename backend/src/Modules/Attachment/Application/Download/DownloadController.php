<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Download;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Attachment\Domain\Attachment;
use App\Modules\Attachment\Infra\LocalFileStorage;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketPolicy;
use Psr\Http\Message\ResponseInterface;

class DownloadController extends ControllerAbstract
{
    public function __construct(private readonly LocalFileStorage $storage)
    {
    }

    public function run(IdDTO $dto): ResponseInterface
    {
        $attachment = Attachment::getById($dto->id) ?? throw new NotFoundException('Anexo não encontrado.');
        $ticket     = Ticket::getById($attachment->getTicketId()) ?? throw new NotFoundException('Chamado não encontrado.');

        if (!TicketPolicy::canAccess($ticket, $this->getAuthUser())) {
            throw new ForbiddenException('Você não tem acesso a este anexo.');
        }

        $contents = $this->storage->read($attachment->getStorageName());
        $this->response->getBody()->write($contents);

        return $this->response
            ->withHeader('Content-Type', $attachment->getMimeType() . '; charset=utf-8')
            ->withHeader('Content-Disposition', "attachment; filename*=UTF-8''" . rawurlencode($attachment->getOriginalName()))
            ->withHeader('Content-Length', (string) strlen($contents))

            ->withHeader('X-Content-Type-Options', 'nosniff');
    }
}
