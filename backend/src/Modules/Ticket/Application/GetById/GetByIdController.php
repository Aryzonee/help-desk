<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\GetById;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryEntry;
use App\Modules\Ticket\Domain\TicketPolicy;
use Psr\Http\Message\ResponseInterface;

class GetByIdController extends ControllerAbstract
{
    public function run(IdDTO $dto): ResponseInterface
    {
        $ticket = Ticket::getById($dto->id) ?? throw new NotFoundException('Chamado não encontrado.');

        if (!TicketPolicy::canAccess($ticket, $this->getAuthUser())) {
            throw new ForbiddenException('Você não tem acesso a este chamado.');
        }

        return $this->replyRequest([

            'ticket'  => (Ticket::getDetail($dto->id) ?? []) + $ticket->toArray(),
            'history' => array_map(static fn (TicketHistoryEntry $entry): array => $entry->toArray(), Ticket::getHistory($dto->id)),
        ]);
    }
}
