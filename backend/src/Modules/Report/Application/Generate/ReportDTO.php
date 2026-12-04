<?php

declare(strict_types=1);

namespace App\Modules\Report\Application\Generate;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Exceptions\ValidationException;
use App\ApplicationBase\Validator\Validator;
use App\Modules\Report\Domain\ReportType;

class ReportDTO extends DTOAbstract
{
    public ReportType $type;
    #[OptionalAttribute]
    public ?string $dateFrom = null;
    #[OptionalAttribute]
    public ?string $dateTo = null;

    public static function validate(array $data): void
    {
        if (!in_array($data['type'] ?? '', ReportType::values(), true)) {
            throw new ValidationException(['type' => 'Tipo de relatório inválido.']);
        }

        Validator::parseQueryDateRange($data);
    }
}
