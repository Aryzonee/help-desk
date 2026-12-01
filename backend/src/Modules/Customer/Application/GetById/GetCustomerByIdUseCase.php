<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\GetById;

use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\Customer;
use App\Modules\Customer\Domain\CustomerRepository;

final class GetCustomerByIdUseCase
{
    public function __construct(private readonly CustomerRepository $customers)
    {
    }

    public function execute(int $id): Customer
    {
        $customer = $this->customers->findById($id);

        if ($customer === null) {
            throw new NotFoundException('Cliente não encontrado.');
        }

        return $customer;
    }
}