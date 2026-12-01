<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Search;

use App\ApplicationBase\Response\Page;
use App\Modules\Customer\Domain\Customer;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\Customer\Domain\CustomerSearchCriteria;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SearchCustomersUseCase
{
    public function __construct(private readonly CustomerRepository $customers)
    {
    }

    public function execute(Request $request): Page
    {
        $page = $this->customers->search(CustomerSearchCriteria::fromQuery($request->getQueryParams()));

        return new Page(
            array_map(static fn (Customer $customer): array => $customer->toArray(), $page->items),
            $page->total,
            $page->page,
            $page->perPage,
        );
    }
}