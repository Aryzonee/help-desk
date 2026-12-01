<?php

declare(strict_types=1);

namespace App\ApplicationBase\Audit;

use App\ApplicationBase\Database\DatabaseInterface;

/**
 * Log de auditoria em tabela dedicada.
 * Todas as operações sensíveis registram um evento auditável.
 */
final class AuditLogger
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param array<string, mixed>|null $details
     */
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
}