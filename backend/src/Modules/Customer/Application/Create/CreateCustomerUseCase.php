<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Create;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\Customer\Domain\Customer;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\User\Domain\User;
use App\Modules\User\Domain\UserRepository;
use App\Modules\User\Domain\UserRole;

/**
 * Caso de uso: criar cliente.
 * Se `password` for informado, um usuário de acesso (perfil cliente)
 * é criado e vinculado ao registro do cliente.
 */
final class CreateCustomerUseCase
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly UserRepository $users,
        private readonly PasswordHasher $passwordHasher,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(CreateCustomerRequestDto $dto, AuthenticatedUser $actor): Customer
    {
        if ($this->customers->findByEmail($dto->email) !== null) {
            throw new ConflictException('Já existe um cliente com este e-mail.');
        }

        if ($this->customers->findByDocument($dto->document) !== null) {
            throw new ConflictException('Já existe um cliente com este documento.');
        }

        $userId = null;

        if ($dto->password !== null) {
            if ($this->users->findByEmail($dto->email) !== null) {
                throw new ConflictException('Já existe um usuário com este e-mail.');
            }

            $userId = $this->createCustomerUser($dto);
        }

        $customer = Customer::create($userId, $dto->name, $dto->email, $dto->document, $dto->phone);
        $id = $this->customers->save($customer);

        $this->audit->log($actor->id, 'customer.create', 'customer', (string) $id, ['email' => $dto->email]);

        return $this->customers->findById($id) ?? $customer;
    }

    private function createCustomerUser(CreateCustomerRequestDto $dto): int
    {
        $user = User::create(
            name: $dto->name,
            email: $dto->email,
            passwordHash: $this->passwordHasher->hash($dto->password),
            role: UserRole::CUSTOMER,
        );

        return $this->users->save($user);
    }
}