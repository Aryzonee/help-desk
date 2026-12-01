<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Delete;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: desativar cliente (soft delete).
 * Nunca remove fisicamente: os chamados e o histórico continuam apontando para o registro.
 * O login do portal do cliente, se houver, é desativado junto.
 */
final class DeleteCustomerUseCase
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly UserRepository $users,
        private readonly DatabaseInterface $db,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, AuthenticatedUser $actor): void
    {
        $customer = $this->customers->findById($id);

        if ($customer === null) {
            throw new NotFoundException('Cliente não encontrado.');
        }

        $this->db->beginTransaction();
        try {
            $this->customers->deactivate($id);
            if ($customer->getUserId() !== null) {
                $this->users->deactivate($customer->getUserId());
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $this->audit->log($actor->id, 'customer.deactivate', 'customer', (string) $id);
    }
}
