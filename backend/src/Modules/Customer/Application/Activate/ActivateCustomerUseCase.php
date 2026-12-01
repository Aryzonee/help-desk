<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Activate;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\CustomerRepository;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: reativar cliente desativado, junto com o login do portal (se houver).
 */
final class ActivateCustomerUseCase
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
            $this->customers->activate($id);
            if ($customer->getUserId() !== null) {
                $this->users->activate($customer->getUserId());
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $this->audit->log($actor->id, 'customer.activate', 'customer', (string) $id);
    }
}
