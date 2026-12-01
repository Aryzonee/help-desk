<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Delete;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Customer\Domain\CustomerRepository;

/**
 * Caso de uso: desativar cliente.
 * Clientes com chamados não podem ser removidos fisicamente.
 */
final class DeleteCustomerUseCase
{
    public function __construct(
        private readonly CustomerRepository $customers,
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

        $ticketCount = (int) $this->db->fetchValue('SELECT COUNT(*) FROM tickets WHERE customer_id = :id', ['id' => $id], ['id']);

        if ($ticketCount > 0) {
            throw new ConflictException('Cliente possui chamados vinculados; o registro foi desativado em vez de removido.');
        }

        $this->customers->deactivate($id);

        $this->audit->log($actor->id, 'customer.deactivate', 'customer', (string) $id);
    }
}