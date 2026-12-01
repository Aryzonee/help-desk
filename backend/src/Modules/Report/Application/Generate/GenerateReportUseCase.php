<?php

declare(strict_types=1);

namespace App\Modules\Report\Application\Generate;

use App\Modules\Report\Domain\ReportRepository;
use App\Modules\Report\Domain\ReportType;

/**
 * Caso de uso: gerar relatório em memória (JSON).
 */
final class GenerateReportUseCase
{
    public function __construct(private readonly ReportRepository $reports)
    {
    }

    /** @return array<string, mixed> */
    public function execute(ReportType $type, array $filters): array
    {
        $rows = match ($type) {
            ReportType::BY_STATUS   => $this->reports->byStatus($filters),
            ReportType::BY_PRIORITY => $this->reports->byPriority($filters),
            ReportType::BY_CATEGORY => $this->reports->byCategory($filters),
            ReportType::BY_ANALYST  => $this->reports->byAnalyst($filters),
        };

        return [
            'type'      => $type->value,
            'type_label'=> $type->label(),
            'rows'      => $rows,
            'totals'    => ['rows' => count($rows), 'tickets' => array_sum(array_column($rows, 'total'))],
        ];
    }
}