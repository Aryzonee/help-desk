<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Infra;

use App\ApplicationBase\Abstracts\RepositoryAbstract;

final class DashboardRepository extends RepositoryAbstract
{
    public static function getIndicators(): array
    {
        $db = self::db();
        $openStatuses = "('open', 'in_progress', 'waiting_customer')";
        $todayStart   = (new \DateTimeImmutable())->format('Y-m-d 00:00:00');

        return [
            'totals' => [
                'open'             => (int) $db->fetchValue("SELECT COUNT(*) FROM tickets WHERE status IN {$openStatuses}"),
                'in_progress'      => (int) $db->fetchValue("SELECT COUNT(*) FROM tickets WHERE status = 'in_progress'"),
                'waiting_customer' => (int) $db->fetchValue("SELECT COUNT(*) FROM tickets WHERE status = 'waiting_customer'"),
                'resolved'         => (int) $db->fetchValue("SELECT COUNT(*) FROM tickets WHERE status = 'resolved'"),
                'closed'           => (int) $db->fetchValue("SELECT COUNT(*) FROM tickets WHERE status = 'closed'"),
                'created_today'    => (int) $db->fetchValue('SELECT COUNT(*) FROM tickets WHERE created_at >= :today', ['today' => $todayStart]),
                'resolved_today'   => (int) $db->fetchValue("SELECT COUNT(*) FROM tickets WHERE status = 'closed' AND closed_at >= :today", ['today' => $todayStart]),
            ],
            'by_status' => $db->fetchAll(
                'SELECT status, COUNT(*) AS total FROM tickets GROUP BY status ORDER BY total DESC',
            ),
            'by_priority' => $db->fetchAll(
                'SELECT priority, COUNT(*) AS total FROM tickets GROUP BY priority ORDER BY total DESC',
            ),
            'by_category' => $db->fetchAll(
                'SELECT c.id, c.name, COUNT(t.id) AS total
                 FROM categories c
                 LEFT JOIN tickets t ON t.category_id = c.id
                 GROUP BY c.id, c.name
                 ORDER BY total DESC
                 LIMIT 8',
            ),
            'per_analyst' => $db->fetchAll(
                "SELECT u.id, u.name, COUNT(t.id) AS total
                 FROM users u
                 LEFT JOIN tickets t ON t.assigned_to = u.id AND t.status IN {$openStatuses}
                 WHERE u.role = 'analyst'
                 GROUP BY u.id, u.name
                 ORDER BY total DESC
                 LIMIT 8",
            ),
            'recent' => $db->fetchAll(
                'SELECT t.id, t.number, t.subject, t.status, t.priority, t.created_at, c.name AS customer_name
                 FROM tickets t
                 INNER JOIN customers c ON c.id = t.customer_id
                 ORDER BY t.created_at DESC, t.id DESC
                 LIMIT 8',
            ),
        ];
    }
}
