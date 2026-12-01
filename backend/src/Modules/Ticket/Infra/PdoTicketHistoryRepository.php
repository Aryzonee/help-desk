<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Infra;

use App\ApplicationBase\Database\DatabaseInterface;
use App\Modules\Ticket\Domain\TicketHistoryEntry;
use App\Modules\Ticket\Domain\TicketHistoryRepository;

final class PdoTicketHistoryRepository implements TicketHistoryRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function record(TicketHistoryEntry $entry): void
    {
        $this->db->insert('ticket_history', [
            'ticket_id'   => $entry->ticketId,
            'user_id'     => $entry->userId,
            'action'      => $entry->action->value,
            'description' => $entry->description,
        ]);
    }

    public function findByTicketId(int $ticketId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT h.*, u.name AS user_name
             FROM ticket_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.ticket_id = :ticket_id
             ORDER BY h.created_at ASC, h.id ASC',
            ['ticket_id' => $ticketId],
            ['ticket_id'],
        );

        return array_map(
            static fn (array $row): TicketHistoryEntry => TicketHistoryEntry::fromState($row),
            $rows,
        );
    }
}