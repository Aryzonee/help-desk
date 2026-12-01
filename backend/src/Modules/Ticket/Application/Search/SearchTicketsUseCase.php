<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Search;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Response\Page;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Ticket\Domain\TicketRepository;
use App\Modules\Ticket\Domain\TicketSearchCriteria;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Caso de uso: busca avançada de chamados com filtros e paginação.
 * Clientes veem somente os próprios chamados.
 */
final class SearchTicketsUseCase
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly CustomerRepository $customers,
    ) {
    }

    public function execute(Request $request, AuthenticatedUser $actor): Page
    {
        $query = $request->getQueryParams();

        if ($actor->role === 'customer') {
            $customer = $this->customers->findByUserId($actor->id);
            if ($customer === null) {
                throw new ForbiddenException('Nenhum registro de cliente vinculado ao seu usuário.');
            }
            $query['customer_id'] = (string) $customer->getId();
        }

        $criteria = TicketSearchCriteria::fromQuery($query);

        return $this->tickets->search($criteria);
    }
}