<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Create;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use App\Modules\Customer\Domain\Customer;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use Psr\Http\Message\ResponseInterface;

class CreateController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(CreateDTO $dto): ResponseInterface
    {
        $actor = $this->getAuthUser();
        $customerId = $dto->customerId;

        if ($actor->role === 'customer') {
            $own = Customer::getByUserId($actor->id)
                ?? throw new ForbiddenException('Nenhum registro de cliente vinculado ao seu usuário.');
            $customerId = $own->getId();
        }

        if ($customerId === null) {
            throw new NotFoundException('Cliente não informado.');
        }

        $customer = Customer::getById($customerId);
        if ($customer === null || !$customer->isActive()) {
            throw new NotFoundException('Cliente não encontrado ou inativo.');
        }

        if ($dto->categoryId !== null) {
            $category = Category::getById($dto->categoryId);
            if ($category === null || !$category->isActive()) {
                throw new NotFoundException('Categoria não encontrada ou inativa.');
            }
        }

        $number = Ticket::nextNumber();
        $ticket = Ticket::open(
            number: $number,
            subject: $dto->subject,
            description: $dto->description,
            customerId: $customerId,
            categoryId: $dto->categoryId,
            priority: $dto->priority,
            createdBy: $actor->id,
            dueAt: $dto->dueAt,
        );
        $ticketId = $ticket->save();

        Ticket::addHistory($ticketId, $actor->id, TicketHistoryAction::CREATED, "Chamado aberto: {$ticket->getSubject()}");
        $this->audit->log($actor->id, 'ticket.create', 'ticket', (string) $ticketId, ['number' => $number]);

        return $this->replyRequest(Ticket::getDetail($ticketId) ?? $ticket->toArray(), 201);
    }
}
