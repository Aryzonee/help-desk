<?php

declare(strict_types=1);

namespace App\Modules\Report\Application\ExportCsv;

use App\Modules\Report\Domain\ReportRepository;
use App\Modules\Report\Domain\ReportType;
use App\Modules\Report\Infra\CsvExporter;

/**
 * Caso de uso: exportar relatório em CSV.
 */
final class ExportCsvUseCase
{
    public const HEADERS = [
        ReportType::BY_STATUS->value   => ['Status', 'Total'],
        ReportType::BY_PRIORITY->value => ['Prioridade', 'Total', 'Tempo médio (h)'],
        ReportType::BY_CATEGORY->value => ['Categoria', 'Total'],
        ReportType::BY_ANALYST->value  => ['Analista', 'Total'],
    ];

    public function __construct(
        private readonly ReportRepository $reports,
        private readonly CsvExporter $exporter,
    ) {
    }

    public function execute(ReportType $type, array $filters): string
    {
        $rows = match ($type) {
            ReportType::BY_STATUS   => $this->reports->byStatus($filters),
            ReportType::BY_PRIORITY => $this->reports->byPriority($filters),
            ReportType::BY_CATEGORY => $this->reports->byCategory($filters),
            ReportType::BY_ANALYST  => $this->reports->byAnalyst($filters),
        };

        return $this->exporter->export(self::HEADERS[$type->value], $rows);
    }
}