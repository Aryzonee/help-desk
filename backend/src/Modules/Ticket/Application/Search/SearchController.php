<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Search;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\Modules\Customer\Domain\Customer;
use App\Modules\Ticket\Domain\Ticket;
use Psr\Http\Message\ResponseInterface;

class SearchController extends ControllerAbstract
{
    public function run(SearchDTO $dto): ResponseInterface
    {
        $actor   = $this->getAuthUser();
        $filters = $this->getQueryFiltersFromDTO($dto);

        if ($actor->role === 'customer') {
            $customer = Customer::getByUserId($actor->id)
                ?? throw new ForbiddenException('Nenhum registro de cliente vinculado ao seu usuário.');
            $filters['customerId'] = $customer->getId();
        }

        return $this->replyRequest(Ticket::search(...$filters));
    }
}
