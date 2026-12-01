<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

/**
 * Tipos de evento registrados no histórico do chamado.
 */
enum TicketHistoryAction: string
{
    case CREATED = 'created';
    case UPDATED = 'updated';
    case COMMENTED = 'commented';
    case STATUS_CHANGED = 'status_changed';
    case ASSIGNED = 'assigned';
    case ATTACHMENT_ADDED = 'attachment_added';

    public function label(): string
    {
        return match ($this) {
            self::CREATED          => 'Abertura',
            self::UPDATED          => 'Atualização',
            self::COMMENTED        => 'Comentário',
            self::STATUS_CHANGED   => 'Mudança de status',
            self::ASSIGNED         => 'Atribuição',
            self::ATTACHMENT_ADDED => 'Anexo',
        };
    }
}