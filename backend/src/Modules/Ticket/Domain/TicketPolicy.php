<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

use App\ApplicationBase\Auth\AuthenticatedUser;

/**
 * Regras de acesso e autorização sobre chamados (domain service).
 *
 * - Admin/analista: acesso total.
 * - Cliente: somente chamados cujo customer_id pertença ao seu usuário.
 */
final class TicketPolicy
{
    public function canAccess(Ticket $ticket, AuthenticatedUser $actor, ?int $ownerCustomerId): bool
    {
        return match ($actor->role) {
            'admin', 'analyst' => true,
            'customer'         => $ownerCustomerId !== null && $ticket->isOwnedByCustomer($ownerCustomerId),
            default            => false,
        };
    }

    public function canClose(Ticket $ticket, AuthenticatedUser $actor, ?int $ownerCustomerId): bool
    {
        if (!$this->canAccess($ticket, $actor, $ownerCustomerId)) {
            return false;
        }

        // Cliente pode fechar o próprio chamado, desde que não esteja fechado.
        return $actor->role === 'customer' ? !$ticket->isClosed() : !$ticket->isClosed();
    }

    public function sameRole(string $actorRole, string ...$allowed): bool
    {
        return in_array($actorRole, $allowed, true);
    }
}