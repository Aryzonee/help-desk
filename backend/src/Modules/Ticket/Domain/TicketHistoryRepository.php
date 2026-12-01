<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

interface TicketHistoryRepository
{
    public function record(TicketHistoryEntry $entry): void;

    /** @return list<TicketHistoryEntry> */
    public function findByTicketId(int $ticketId): array;
}