<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Update;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use Psr\Http\Message\ResponseInterface;

class UpdateController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(UpdateDTO $dto): ResponseInterface
    {
        $actor  = $this->getAuthUser();
        $ticket = Ticket::getById($dto->id) ?? throw new NotFoundException('Chamado não encontrado.');

        if (!in_array($actor->role, ['admin', 'analyst'], true)) {
            throw new ForbiddenException('Somente admin/analista podem editar chamados.');
        }

        if ($ticket->isClosed()) {
            throw new ConflictException('Chamado fechado não pode ser editado.');
        }

        if ($dto->categoryId !== null && $dto->categoryId !== $ticket->getCategoryId()) {
            $category = Category::getById($dto->categoryId);
            if ($category === null || !$category->isActive()) {
                throw new NotFoundException('Categoria não encontrada ou inativa.');
            }
        }

        $ticket->updateDetails($dto->subject, $dto->description, $dto->categoryId, $dto->priority, $dto->dueAt);
        $ticket->update();

        Ticket::addHistory($dto->id, $actor->id, TicketHistoryAction::UPDATED, 'Chamado atualizado.');
        $this->audit->log($actor->id, 'ticket.update', 'ticket', (string) $dto->id);

        return $this->replyRequest(Ticket::getDetail($dto->id) ?? $ticket->toArray());
    }
}
