<?php

declare(strict_types=1);

namespace App\Modules\Report\Infra;

use App\ApplicationBase\Database\DatabaseInterface;
use App\Modules\Report\Domain\ReportRepository;

final class PdoReportRepository implements ReportRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function byStatus(array $filters): array
    {
        [$where, $params] = $this->period($filters);

        $rows = $this->db->fetchAll(
            "SELECT t.status AS label, COUNT(*) AS total
             FROM tickets t
             {$where}
             GROUP BY t.status
             ORDER BY total DESC",
            $params,
        );

        return array_map(static fn (array $r): array => ['label' => \App\Modules\Ticket\Domain\TicketStatus::from((string) $r['label'])->label()] + $r, $rows);
    }

    public function byPriority(array $filters): array
    {
        [$where, $params] = $this->period($filters);

        $rows = $this->db->fetchAll(
            "SELECT t.priority AS label, COUNT(*) AS total, ROUND(AVG(TIMESTAMPDIFF(MINUTE, t.created_at, COALESCE(t.closed_at, NOW()))) / 60, 1) AS avg_hours
             FROM tickets t
             {$where}
             GROUP BY t.priority
             ORDER BY total DESC",
            $params,
        );

        return array_map(static fn (array $r): array => ['label' => \App\Modules\Ticket\Domain\TicketPriority::from((string) $r['label'])->label()] + $r, $rows);
    }

    public function byCategory(array $filters): array
    {
        [$where, $params] = $this->period($filters);

        return $this->db->fetchAll(
            "SELECT COALESCE(c.name, 'Sem categoria') AS label, COUNT(t.id) AS total
             FROM tickets t
             LEFT JOIN categories c ON c.id = t.category_id
             {$where}
             GROUP BY c.name
             ORDER BY total DESC",
            $params,
        );
    }

    public function byAnalyst(array $filters): array
    {
        [$where, $params] = $this->period($filters);

        return $this->db->fetchAll(
            "SELECT COALESCE(u.name, 'Não atribuído') AS label, COUNT(t.id) AS total
             FROM tickets t
             LEFT JOIN users u ON u.id = t.assigned_to
             {$where}
             GROUP BY u.name
             ORDER BY total DESC",
            $params,
        );
    }

    /** @return array{string, array<string, mixed>} */
    private function period(array $filters): array
    {
        $parts = [];
        $params = [];

        foreach (['date_from', 'date_to'] as $field) {
            $value = (string) ($filters[$field] ?? '');
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($value !== '' && ($date === false || $date->format('Y-m-d') !== $value)) {
                throw new \App\ApplicationBase\Exceptions\ValidationException([$field => "O campo {$field} deve ser uma data no formato AAAA-MM-DD."]);
            }
        }

        if (($filters['date_from'] ?? '') !== '') {
            $parts[] = 't.created_at >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (($filters['date_to'] ?? '') !== '') {
            $parts[] = 't.created_at <= :date_to';
            $params['date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        return [$parts === [] ? '' : 'WHERE ' . implode(' AND ', $parts), $params];
    }
}