<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Assign;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class AssignController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(AssignDTO $dto): ResponseInterface
    {
        $actor  = $this->getAuthUser();
        $ticket = Ticket::getById($dto->id) ?? throw new NotFoundException('Chamado não encontrado.');

        if ($ticket->isClosed()) {
            throw new ConflictException('Chamado fechado não pode ser atribuído.');
        }

        $analyst = User::getById($dto->assignedTo);
        if ($analyst === null || !$analyst->getRole()->isAnalyst() || !$analyst->isActive()) {
            throw new ConflictException('O usuário informado deve ser um analista ativo.');
        }

        $previousStatus = $ticket->getStatus();
        $ticket->assign($analyst->getId());
        $ticket->update();

        Ticket::addHistory($dto->id, $actor->id, TicketHistoryAction::ASSIGNED, "Chamado atribuído a {$analyst->getName()}."
            . ($ticket->getStatus() !== $previousStatus ? " Status: {$ticket->getStatus()->label()}." : ''));
        $this->audit->log($actor->id, 'ticket.assign', 'ticket', (string) $dto->id, ['analyst_id' => $analyst->getId()]);

        return $this->replyRequest(Ticket::getDetail($dto->id) ?? $ticket->toArray());
    }
}
