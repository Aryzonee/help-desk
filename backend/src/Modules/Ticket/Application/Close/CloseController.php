<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Close;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketPolicy;
use App\Modules\Ticket\Domain\TicketStatus;
use Psr\Http\Message\ResponseInterface;

class CloseController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(IdDTO $dto): ResponseInterface
    {
        $actor  = $this->getAuthUser();
        $ticket = Ticket::getById($dto->id) ?? throw new NotFoundException('Chamado não encontrado.');

        if (!TicketPolicy::canClose($ticket, $actor)) {
            throw new ForbiddenException('Você não pode fechar este chamado.');
        }

        $ticket->changeStatus(TicketStatus::CLOSED);
        $ticket->update();

        Ticket::addHistory($dto->id, $actor->id, TicketHistoryAction::STATUS_CHANGED, 'Chamado fechado.');
        $this->audit->log($actor->id, 'ticket.close', 'ticket', (string) $dto->id);

        return $this->replyRequest(Ticket::getDetail($dto->id) ?? $ticket->toArray());
    }
}
