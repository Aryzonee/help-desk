<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Infra;

use App\ApplicationBase\Abstracts\RepositoryAbstract;
use App\ApplicationBase\Database\Database;
use App\ApplicationBase\Response\Page;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketHistoryAction;
use App\Modules\Ticket\Domain\TicketHistoryEntry;
use App\Modules\Ticket\Domain\TicketPriority;
use App\Modules\Ticket\Domain\TicketStatus;

final class TicketRepository extends RepositoryAbstract
{
    public static function save(Ticket $ticket): int
    {
        return self::insert('tickets', [
            'number'      => $ticket->getNumber(),
            'subject'     => $ticket->getSubject(),
            'description' => $ticket->getDescription(),
            'customer_id' => $ticket->getCustomerId(),
            'category_id' => $ticket->getCategoryId(),
            'assigned_to' => $ticket->getAssignedTo(),
            'created_by'  => $ticket->getCreatedBy(),
            'status'      => $ticket->getStatus()->value,
            'priority'    => $ticket->getPriority()->value,
            'due_at'      => $ticket->getDueAt()?->format('Y-m-d H:i:s'),
        ]);
    }

    public static function update(Ticket $ticket): void
    {
        $sql = 'UPDATE tickets SET
                    subject     = :subject,
                    description = :description,
                    category_id = :category_id,
                    assigned_to = :assigned_to,
                    status      = :status,
                    priority    = :priority,
                    due_at      = :due_at,
                    closed_at   = :closed_at
                WHERE id = :id';

        self::prepareAndExecute($sql, [
            'subject'     => $ticket->getSubject(),
            'description' => $ticket->getDescription(),
            'category_id' => $ticket->getCategoryId(),
            'assigned_to' => $ticket->getAssignedTo(),
            'status'      => $ticket->getStatus()->value,
            'priority'    => $ticket->getPriority()->value,
            'due_at'      => $ticket->getDueAt()?->format('Y-m-d H:i:s'),
            'closed_at'   => $ticket->getClosedAt()?->format('Y-m-d H:i:s'),
            'id'          => $ticket->getId(),
        ], ['id']);
    }

    public static function getById(int $id): ?Ticket
    {
        return self::fetchObject('SELECT * FROM tickets WHERE id = :id', ['id' => $id], Ticket::class, ['id']);
    }

    public static function getDetail(int $id): ?array
    {
        $sql = 'SELECT t.*,
                       c.name   AS customer_name,
                       cat.name AS category_name,
                       u.name   AS assigned_name
                FROM tickets t
                LEFT JOIN customers c    ON c.id   = t.customer_id
                LEFT JOIN categories cat ON cat.id = t.category_id
                LEFT JOIN users u        ON u.id   = t.assigned_to
                WHERE t.id = :id';

        return self::db()->fetchOne($sql, ['id' => $id], ['id']);
    }

    public static function search(
        ?string $q,
        ?string $status,
        ?string $priority,
        ?int $categoryId,
        ?int $customerId,
        ?int $assignedTo,
        ?string $dateFrom,
        ?string $dateTo,
        int $page,
        int $perPage,
    ): Page {
        $where  = [];
        $params = [];

        if ($q !== null) {
            $where[] = '(t.number LIKE :q OR t.subject LIKE :q OR c.name LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        if (TicketStatus::tryFrom((string) $status) !== null) {
            $where[] = 't.status = :status';
            $params['status'] = $status;
        }

        if (TicketPriority::tryFrom((string) $priority) !== null) {
            $where[] = 't.priority = :priority';
            $params['priority'] = $priority;
        }

        if ($categoryId !== null) {
            $where[] = 't.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        if ($customerId !== null) {
            $where[] = 't.customer_id = :customer_id';
            $params['customer_id'] = $customerId;
        }

        if ($assignedTo !== null) {
            $where[] = 't.assigned_to = :assigned_to';
            $params['assigned_to'] = $assignedTo;
        }

        if ($dateFrom !== null) {
            $where[] = 't.created_at >= :date_from';
            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if ($dateTo !== null) {
            $where[] = 't.created_at <= :date_to';
            $params['date_to'] = $dateTo . ' 23:59:59';
        }

        $columns = 't.id, t.number, t.subject, t.status, t.priority, t.created_at, t.updated_at, t.due_at, t.closed_at,
                    t.customer_id, c.name AS customer_name,
                    t.category_id, cat.name AS category_name,
                    t.assigned_to, u.name AS assigned_name';

        $from = 'FROM tickets t
                 INNER JOIN customers c   ON c.id   = t.customer_id
                 LEFT JOIN categories cat ON cat.id = t.category_id
                 LEFT JOIN users u        ON u.id   = t.assigned_to';

        return self::fetchPage($columns, $from, $where, $params, 't.created_at DESC, t.id DESC', $page, $perPage, static fn (array $row): array => [
            'id'             => (int) $row['id'],
            'number'         => (string) $row['number'],
            'subject'        => (string) $row['subject'],
            'status'         => (string) $row['status'],
            'status_label'   => TicketStatus::from((string) $row['status'])->label(),
            'priority'       => (string) $row['priority'],
            'priority_label' => TicketPriority::from((string) $row['priority'])->label(),
            'customer_id'    => (int) $row['customer_id'],
            'customer_name'  => (string) $row['customer_name'],
            'category_id'    => $row['category_id'] !== null ? (int) $row['category_id'] : null,
            'category_name'  => $row['category_name'] !== null ? (string) $row['category_name'] : null,
            'assigned_to'    => $row['assigned_to'] !== null ? (int) $row['assigned_to'] : null,
            'assigned_name'  => $row['assigned_name'] !== null ? (string) $row['assigned_name'] : null,
            'due_at'         => $row['due_at'],
            'closed_at'      => $row['closed_at'],
            'created_at'     => (string) $row['created_at'],
        ]);
    }

    public static function nextNumber(): string
    {
        $value = Database::transaction(static function (): int {
            self::prepareAndExecute('UPDATE sequences SET value = value + 1 WHERE name = :name', ['name' => 'ticket_number']);

            return (int) self::db()->fetchValue('SELECT value FROM sequences WHERE name = :name', ['name' => 'ticket_number']);
        });

        return sprintf('HD-%06d', $value);
    }

    public static function addHistory(int $ticketId, ?int $userId, TicketHistoryAction $action, string $description): void
    {
        self::insert('ticket_history', [
            'ticket_id'   => $ticketId,
            'user_id'     => $userId,
            'action'      => $action->value,
            'description' => $description,
        ]);
    }

    public static function getHistory(int $ticketId): array
    {
        $sql = 'SELECT h.*, u.name AS user_name
                FROM ticket_history h
                LEFT JOIN users u ON u.id = h.user_id
                WHERE h.ticket_id = :ticket_id
                ORDER BY h.created_at ASC, h.id ASC';

        return self::fetchMultiObject($sql, ['ticket_id' => $ticketId], TicketHistoryEntry::class, ['ticket_id']);
    }
}
