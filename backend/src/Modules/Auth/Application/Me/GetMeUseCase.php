<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Me;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: dados do usuário autenticado (perfil/logado).
 */
final class GetMeUseCase
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly CustomerRepository $customers,
    ) {
    }

    /** @return array<string, mixed> */
    public function execute(AuthenticatedUser $actor): array
    {
        $user = $this->users->findById($actor->id);

        if ($user === null) {
            throw new NotFoundException('Usuário não encontrado.');
        }

        $customer = null;
        if ($user->getRole()->isCustomer()) {
            $customer = $this->customers->findByUserId($user->getId());
        }

        return [
            'user'        => $user->toArray(),
            'customer_id' => $customer?->getId(),
        ];
    }
}