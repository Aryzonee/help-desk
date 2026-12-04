<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Domain;

use App\Modules\Dashboard\Infra\DashboardRepository;

trait Actions
{
    public static function getIndicators(): array
    {
        return DashboardRepository::getIndicators();
    }
}
