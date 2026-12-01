<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Update;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\Customer;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\User\Domain\UserRepository;
use App\ApplicationBase\Database\DatabaseInterface;

final class UpdateCustomerUseCase
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly UserRepository $users,
        private readonly DatabaseInterface $db,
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

        // o login do portal (users) precisa acompanhar nome e e-mail, senão o cliente
        // não entra com o e-mail mostrado no cadastro
        $user = $customer->getUserId() !== null ? $this->users->findById($customer->getUserId()) : null;
        if ($user !== null) {
            $other = $this->users->findByEmail($dto->email);
            if ($other !== null && $other->getId() !== $user->getId()) {
                throw new ConflictException('Este e-mail já é usado por outro usuário do sistema.');
            }
        }

        $customer->rename($dto->name);
        $customer->changeEmail($dto->email);
        $customer->changePhone($dto->phone);

        $this->db->beginTransaction();
        try {
            $this->customers->update($customer);
            if ($user !== null) {
                $user->rename($dto->name);
                $user->changeEmail($dto->email);
                $this->users->update($user);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $this->audit->log($actor->id, 'customer.update', 'customer', (string) $customer->getId());

        return $customer;
    }
}