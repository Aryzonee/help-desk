<?php

declare(strict_types=1);

namespace App\ApplicationBase\Audit;

use App\ApplicationBase\Database\DatabaseInterface;

final class AuditLogger
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function log(
        ?int $userId,
        string $action,
        string $resource,
        ?string $resourceId = null,
        ?array $details = null,
        ?string $ipAddress = null,
    ): void {
        $this->db->insert('audit_logs', [
            'user_id'     => $userId,
            'action'      => $action,
            'resource'    => $resource,
            'resource_id' => $resourceId,
            'details'     => $details !== null ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            'ip_address'  => $ipAddress,
        ]);
    }

    public function recentLoginFailures(string $email, ?string $ipAddress, int $minutes): array
    {
        $since = (new \DateTimeImmutable("-{$minutes} minutes"))->format('Y-m-d H:i:s');

        $row = $this->db->fetchOne(
            "SELECT
                COALESCE(SUM(LOWER(JSON_UNQUOTE(JSON_EXTRACT(details, '$.email'))) = LOWER(:email)), 0) AS by_email,
                COALESCE(SUM(ip_address = :ip), 0) AS by_ip
             FROM audit_logs
             WHERE action = 'auth.login_failed' AND created_at >= :since",
            ['email' => $email, 'ip' => $ipAddress ?? '', 'since' => $since],
        );

        return ['email' => (int) ($row['by_email'] ?? 0), 'ip' => (int) ($row['by_ip'] ?? 0)];
    }
}