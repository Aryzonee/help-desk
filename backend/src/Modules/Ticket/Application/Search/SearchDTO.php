<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Search;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Validator\Validator;

class SearchDTO extends DTOAbstract
{
    #[OptionalAttribute]
    public ?string $q = null;
    #[OptionalAttribute]
    public ?string $status = null;
    #[OptionalAttribute]
    public ?string $priority = null;
    #[OptionalAttribute]
    public ?int $categoryId = null;

    #[OptionalAttribute]
    public ?int $customerId = null;
    #[OptionalAttribute]
    public ?int $assignedTo = null;
    #[OptionalAttribute]
    public ?string $dateFrom = null;
    #[OptionalAttribute]
    public ?string $dateTo = null;
    public int $page = 1;
    public int $perPage = 15;

    public static function validate(array $data): void
    {
        Validator::parseQueryDateRange($data);
    }
}
