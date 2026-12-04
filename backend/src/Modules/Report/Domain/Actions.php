<?php

declare(strict_types=1);

namespace App\Modules\Report\Domain;

use App\Modules\Report\Infra\ReportRepository;

trait Actions
{
    public static function getRows(ReportType $type, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        return match ($type) {
            ReportType::BY_STATUS   => ReportRepository::byStatus($dateFrom, $dateTo),
            ReportType::BY_PRIORITY => ReportRepository::byPriority($dateFrom, $dateTo),
            ReportType::BY_CATEGORY => ReportRepository::byCategory($dateFrom, $dateTo),
            ReportType::BY_ANALYST  => ReportRepository::byAnalyst($dateFrom, $dateTo),
        };
    }
}
