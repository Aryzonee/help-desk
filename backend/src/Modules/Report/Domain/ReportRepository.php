<?php

declare(strict_types=1);

namespace App\Modules\Report\Domain;

/**
 * Porta dos relatórios gerenciais.
 */
interface ReportRepository
{
    /**
     * @param array{date_from?: string, date_to?: string} $filters
     * @return list<array<string, mixed>>
     */
    public function byStatus(array $filters): array;

    /** @return list<array<string, mixed>> */
    public function byPriority(array $filters): array;

    /** @return list<array<string, mixed>> */
    public function byCategory(array $filters): array;

    /** @return list<array<string, mixed>> */
    public function byAnalyst(array $filters): array;
}