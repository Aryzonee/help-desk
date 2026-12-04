<?php

declare(strict_types=1);

namespace App\Modules\Report\Application\Generate;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\Modules\Report\Domain\Report;
use Psr\Http\Message\ResponseInterface;

class GenerateController extends ControllerAbstract
{
    public function run(ReportDTO $dto): ResponseInterface
    {
        $rows = Report::getRows($dto->type, $dto->dateFrom, $dto->dateTo);

        return $this->replyRequest([
            'type'       => $dto->type->value,
            'type_label' => $dto->type->label(),
            'rows'       => $rows,
            'totals'     => ['rows' => count($rows), 'tickets' => array_sum(array_column($rows, 'total'))],
        ]);
    }
}
