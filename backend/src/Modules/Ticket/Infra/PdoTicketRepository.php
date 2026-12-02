<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Infra;

use App\ApplicationBase\Database\DatabaseInterface;
use App\ApplicationBase\Response\Page;
use App\Modules\Ticket\Domain\Ticket;
use App\Modules\Ticket\Domain\TicketRepository;
use App\Modules\Ticket\Domain\TicketSearchCriteria;

final class PdoTicketRepository implements TicketRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function save(Ticket $ticket): int
    {
        return $this->db->insert('tickets', [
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

    public function update(Ticket $ticket): void
    {
        $this->db->execute(
            'UPDATE tickets SET
                subject     = :subject,
                description = :description,
                category_id = :category_id,
                assigned_to = :assigned_to,
                status      = :status,
                priority    = :priority,
                due_at      = :due_at,
                closed_at   = :closed_at
             WHERE id = :id',
            [
                'subject'     => $ticket->getSubject(),
                'description' => $ticket->getDescription(),
                'category_id' => $ticket->getCategoryId(),
                'assigned_to' => $ticket->getAssignedTo(),
                'status'      => $ticket->getStatus()->value,
                'priority'    => $ticket->getPriority()->value,
                'due_at'      => $ticket->getDueAt()?->format('Y-m-d H:i:s'),
                'closed_at'   => $ticket->getClosedAt()?->format('Y-m-d H:i:s'),
                'id'          => $ticket->getId(),
            ],
            ['id'],
        );
    }

    public function findById(int $id): ?Ticket
    {
        $row = $this->db->fetchOne('SELECT * FROM tickets WHERE id = :id', ['id' => $id], ['id']);
        return $row === null ? null : Ticket::fromState($row);
    }

    public function fetchDetail(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT t.*,
                    c.name AS customer_name,
                    cat.name AS category_name,
                    u.name  AS assigned_name
             FROM tickets t
             LEFT JOIN customers c  ON c.id  = t.customer_id
             LEFT JOIN categories cat ON cat.id = t.category_id
             LEFT JOIN users u      ON u.id  = t.assigned_to
             WHERE t.id = :id',
            ['id' => $id],
            ['id'],
        );
    }

    public function search(TicketSearchCriteria $criteria): Page
    {
        $where  = [];
        $params = [];

        if ($criteria->q !== null) {
            $where[] = '(t.number LIKE :q OR t.subject LIKE :q OR c.name LIKE :q)';
            $params['q'] = '%' . $criteria->q . '%';
        }

        if ($criteria->status !== null) {
            $where[] = 't.status = :status';
            $params['status'] = $criteria->status->value;
        }

        if ($criteria->priority !== null) {
            $where[] = 't.priority = :priority';
            $params['priority'] = $criteria->priority->value;
        }

        if ($criteria->categoryId !== null) {
            $where[] = 't.category_id = :category_id';
            $params['category_id'] = $criteria->categoryId;
        }

        if ($criteria->customerId !== null) {
            $where[] = 't.customer_id = :customer_id';
            $params['customer_id'] = $criteria->customerId;
        }

        if ($criteria->assignedTo !== null) {
            $where[] = 't.assigned_to = :assigned_to';
            $params['assigned_to'] = $criteria->assignedTo;
        }

        if ($criteria->dateFrom !== null) {
            $where[] = 't.created_at >= :date_from';
            $params['date_from'] = $criteria->dateFrom->format('Y-m-d 00:00:00');
        }

        if ($criteria->dateTo !== null) {
            $where[] = 't.created_at <= :date_to';
            $params['date_to'] = $criteria->dateTo->format('Y-m-d 23:59:59');
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->db->fetchValue(
            "SELECT COUNT(*)
             FROM tickets t
             INNER JOIN customers c ON c.id = t.customer_id
             {$whereSql}",
            $params,
        );

        $rows = $this->db->fetchAll(
            "SELECT t.id, t.number, t.subject, t.status, t.priority, t.created_at, t.updated_at, t.due_at, t.closed_at,
                    t.customer_id, c.name AS customer_name,
                    t.category_id, cat.name AS category_name,
                    t.assigned_to, u.name AS assigned_name
             FROM tickets t
             INNER JOIN customers c   ON c.id  = t.customer_id
             LEFT JOIN categories cat ON cat.id = t.category_id
             LEFT JOIN users u        ON u.id  = t.assigned_to
             {$whereSql}
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT :limit OFFSET :offset",
            $params + ['limit' => $criteria->perPage, 'offset' => $criteria->offset()],
            ['limit', 'offset'],
        );

        $items = array_map(static function (array $row): array {
            return [
                'id'            => (int) $row['id'],
                'number'        => (string) $row['number'],
                'subject'       => (string) $row['subject'],
                'status'        => (string) $row['status'],
                'status_label'  => \App\Modules\Ticket\Domain\TicketStatus::from((string) $row['status'])->label(),
                'priority'      => (string) $row['priority'],
                'priority_label'=> \App\Modules\Ticket\Domain\TicketPriority::from((string) $row['priority'])->label(),
                'customer_id'   => (int) $row['customer_id'],
                'customer_name' => (string) $row['customer_name'],
                'category_id'   => $row['category_id'] !== null ? (int) $row['category_id'] : null,
                'category_name' => $row['category_name'] !== null ? (string) $row['category_name'] : null,
                'assigned_to'   => $row['assigned_to'] !== null ? (int) $row['assigned_to'] : null,
                'assigned_name' => $row['assigned_name'] !== null ? (string) $row['assigned_name'] : null,
                'due_at'        => $row['due_at'],
                'closed_at'     => $row['closed_at'],
                'created_at'    => (string) $row['created_at'],
            ];
        }, $rows);

        return new Page($items, $total, $criteria->page, $criteria->perPage);
    }

    public function nextNumber(): string
    {
        $this->db->beginTransaction();

        try {
            $this->db->execute(
                'UPDATE sequences SET value = value + 1 WHERE name = :name',
                ['name' => 'ticket_number'],
            );
            $value = (int) $this->db->fetchValue(
                'SELECT value FROM sequences WHERE name = :name',
                ['name' => 'ticket_number'],
            );
            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return sprintf('HD-%06d', $value);
    }
}