<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Comment;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketPolicy;
use App\Modules\Ticket\Domain\TicketStatus;
use Psr\Http\Message\ResponseInterface;

class CommentController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(CommentDTO $dto): ResponseInterface
    {
        $actor  = $this->getAuthUser();
        $ticket = Ticket::getById($dto->id) ?? throw new NotFoundException('Chamado não encontrado.');

        if (!TicketPolicy::canAccess($ticket, $actor)) {
            throw new ForbiddenException('Você não tem acesso a este chamado.');
        }

        if ($ticket->isClosed()) {
            throw new ConflictException('Chamado fechado não aceita novos comentários.');
        }

        Ticket::addHistory($dto->id, $actor->id, TicketHistoryAction::COMMENTED, $dto->content);

        $current = $ticket->getStatus();
        $target  = match (true) {
            $actor->role === 'customer' && $current !== TicketStatus::WAITING_CUSTOMER => TicketStatus::WAITING_CUSTOMER,
            in_array($actor->role, ['admin', 'analyst'], true) && $current === TicketStatus::WAITING_CUSTOMER => TicketStatus::IN_PROGRESS,
            default => null,
        };

        if ($target !== null && $current->canTransitionTo($target)) {
            $ticket->changeStatus($target);
            $ticket->update();
            Ticket::addHistory($dto->id, $actor->id, TicketHistoryAction::STATUS_CHANGED, "Status alterado para \"{$target->label()}\".");
        }

        $this->audit->log($actor->id, 'ticket.comment', 'ticket', (string) $dto->id);

        return $this->replyRequest(Ticket::getDetail($dto->id) ?? $ticket->toArray());
    }
}
