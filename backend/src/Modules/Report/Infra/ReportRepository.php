<?php

declare(strict_types=1);

namespace App\Modules\Report\Infra;

use App\ApplicationBase\Abstracts\RepositoryAbstract;
use App\Modules\Ticket\Domain\TicketPriority;
use App\Modules\Ticket\Domain\TicketStatus;

final class ReportRepository extends RepositoryAbstract
{
    public static function byStatus(?string $dateFrom, ?string $dateTo): array
    {
        [$where, $params] = self::period($dateFrom, $dateTo);

        $rows = self::db()->fetchAll(
            "SELECT t.status AS label, COUNT(*) AS total
             FROM tickets t
             {$where}
             GROUP BY t.status
             ORDER BY total DESC",
            $params,
        );

        return array_map(static fn (array $r): array => ['label' => TicketStatus::from((string) $r['label'])->label()] + $r, $rows);
    }

    public static function byPriority(?string $dateFrom, ?string $dateTo): array
    {
        [$where, $params] = self::period($dateFrom, $dateTo);

        $rows = self::db()->fetchAll(
            "SELECT t.priority AS label, COUNT(*) AS total, ROUND(AVG(TIMESTAMPDIFF(MINUTE, t.created_at, COALESCE(t.closed_at, NOW()))) / 60, 1) AS avg_hours
             FROM tickets t
             {$where}
             GROUP BY t.priority
             ORDER BY total DESC",
            $params,
        );

        return array_map(static fn (array $r): array => ['label' => TicketPriority::from((string) $r['label'])->label()] + $r, $rows);
    }

    public static function byCategory(?string $dateFrom, ?string $dateTo): array
    {
        [$where, $params] = self::period($dateFrom, $dateTo);

        return self::db()->fetchAll(
            "SELECT COALESCE(c.name, 'Sem categoria') AS label, COUNT(t.id) AS total
             FROM tickets t
             LEFT JOIN categories c ON c.id = t.category_id
             {$where}
             GROUP BY c.name
             ORDER BY total DESC",
            $params,
        );
    }

    public static function byAnalyst(?string $dateFrom, ?string $dateTo): array
    {
        [$where, $params] = self::period($dateFrom, $dateTo);

        return self::db()->fetchAll(
            "SELECT COALESCE(u.name, 'Não atribuído') AS label, COUNT(t.id) AS total
             FROM tickets t
             LEFT JOIN users u ON u.id = t.assigned_to
             {$where}
             GROUP BY u.name
             ORDER BY total DESC",
            $params,
        );
    }

    private static function period(?string $dateFrom, ?string $dateTo): array
    {
        $parts  = [];
        $params = [];

        if ($dateFrom !== null) {
            $parts[] = 't.created_at >= :date_from';
            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if ($dateTo !== null) {
            $parts[] = 't.created_at <= :date_to';
            $params['date_to'] = $dateTo . ' 23:59:59';
        }

        return [$parts === [] ? '' : 'WHERE ' . implode(' AND ', $parts), $params];
    }
}
