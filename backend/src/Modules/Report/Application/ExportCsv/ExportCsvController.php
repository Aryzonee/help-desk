<?php

declare(strict_types=1);

namespace App\Modules\Report\Application\ExportCsv;

use App\ApplicationBase\Exceptions\ValidationException;
use App\Modules\Report\Domain\ReportType;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ExportCsvController
{
    public function __construct(private readonly ExportCsvUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $query = $request->getQueryParams();
        $type  = $query['type'] ?? '';

        if (!in_array($type, ReportType::values(), true)) {
            throw new ValidationException(['type' => 'Tipo de relatório inválido.']);
        }

        $filters = [
            'date_from' => isset($query['date_from']) && $query['date_from'] !== '' ? (string) $query['date_from'] : '',
            'date_to'   => isset($query['date_to']) && $query['date_to'] !== '' ? (string) $query['date_to'] : '',
        ];

        $csv = $this->useCase->execute(ReportType::from($type), $filters);

        $response->getBody()->write($csv);

        return $response
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', sprintf('attachment; filename="report_%s_%s.csv"', $type, date('Ymd_His')));
    }
}