<?php

declare(strict_types=1);

namespace App\Modules\Report\Application\ExportCsv;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\Modules\Report\Application\Generate\ReportDTO;
use App\Modules\Report\Domain\Report;
use App\Modules\Report\Infra\CsvExporter;
use Psr\Http\Message\ResponseInterface;

class ExportCsvController extends ControllerAbstract
{
    public function __construct(private readonly CsvExporter $exporter)
    {
    }

    public function run(ReportDTO $dto): ResponseInterface
    {
        $rows = Report::getRows($dto->type, $dto->dateFrom, $dto->dateTo);
        $csv  = $this->exporter->export(Report::CSV_HEADERS[$dto->type->value], $rows);

        $this->response->getBody()->write($csv);

        return $this->response
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', sprintf('attachment; filename="report_%s_%s.csv"', $dto->type->value, date('Ymd_His')));
    }
}
