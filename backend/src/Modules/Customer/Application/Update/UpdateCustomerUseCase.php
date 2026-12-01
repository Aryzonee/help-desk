<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Update;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\Customer;
use App\Modules\Customer\Domain\CustomerRepository;

final class UpdateCustomerUseCase
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(UpdateCustomerRequestDto $dto, AuthenticatedUser $actor): Customer
    {
        $customer = $this->customers->findById($dto->id);

        if ($customer === null) {
            throw new NotFoundException('Cliente não encontrado.');
        }

        if (strcasecmp($customer->getEmail(), $dto->email) !== 0 && $this->customers->findByEmail($dto->email) !== null) {
            throw new ConflictException('Já existe um cliente com este e-mail.');
        }

        $customer->rename($dto->name);
        $customer->changeEmail($dto->email);
        $customer->changePhone($dto->phone);

        $this->customers->update($customer);

        $this->audit->log($actor->id, 'customer.update', 'customer', (string) $customer->getId());

        return $customer;
    }
}