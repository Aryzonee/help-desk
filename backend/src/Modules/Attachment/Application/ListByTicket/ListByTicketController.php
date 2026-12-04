<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\ListByTicket;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Attachment\Domain\Attachment;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketPolicy;
use Psr\Http\Message\ResponseInterface;

class ListByTicketController extends ControllerAbstract
{
    public function run(ListByTicketDTO $dto): ResponseInterface
    {
        $ticket = Ticket::getById($dto->ticketId) ?? throw new NotFoundException('Chamado não encontrado.');

        if (!TicketPolicy::canAccess($ticket, $this->getAuthUser())) {
            throw new ForbiddenException('Você não tem acesso a este chamado.');
        }

        return $this->replyRequest(array_map(
            static fn (Attachment $attachment): array => $attachment->toArray(),
            Attachment::getByTicketId($dto->ticketId),
        ));
    }
}
