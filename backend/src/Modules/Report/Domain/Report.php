<?php

declare(strict_types=1);

namespace App\Modules\Report\Domain;

final class Report
{
    use Actions;

    public const CSV_HEADERS = [
        ReportType::BY_STATUS->value   => ['Status', 'Total'],
        ReportType::BY_PRIORITY->value => ['Prioridade', 'Total', 'Tempo médio (h)'],
        ReportType::BY_CATEGORY->value => ['Categoria', 'Total'],
        ReportType::BY_ANALYST->value  => ['Analista', 'Total'],
    ];
}
