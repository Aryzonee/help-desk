<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Search;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\Modules\Customer\Domain\Customer;
use Psr\Http\Message\ResponseInterface;

class SearchController extends ControllerAbstract
{
    public function run(SearchDTO $dto): ResponseInterface
    {
        $page = Customer::search(...$this->getQueryFiltersFromDTO($dto));

        return $this->replyRequest($page->map(static fn (Customer $customer): array => $customer->toArray()));
    }
}
