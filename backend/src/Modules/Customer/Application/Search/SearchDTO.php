<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Search;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;

class SearchDTO extends DTOAbstract
{
    #[OptionalAttribute]
    public ?string $q = null;
    #[OptionalAttribute]
    public ?bool $isActive = null;
    public int $page = 1;
    public int $perPage = 15;
}
