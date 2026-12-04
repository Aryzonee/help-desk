<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\Modules\Customer\Domain\Customer;

final class TicketPolicy
{
    public static function canAccess(Ticket $ticket, AuthenticatedUser $actor): bool
    {
        return match ($actor->role) {
            'admin', 'analyst' => true,
            'customer'         => ($ownerId = Customer::getByUserId($actor->id)?->getId()) !== null
                && $ticket->isOwnedByCustomer($ownerId),
            default            => false,
        };
    }

    public static function canClose(Ticket $ticket, AuthenticatedUser $actor): bool
    {
        return self::canAccess($ticket, $actor) && !$ticket->isClosed();
    }
}
