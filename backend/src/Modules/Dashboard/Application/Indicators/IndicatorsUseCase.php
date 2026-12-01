<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Application\Indicators;

use App\Modules\Dashboard\Domain\DashboardRepository;

final class IndicatorsUseCase
{
    public function __construct(private readonly DashboardRepository $dashboard)
    {
    }

    /** @return array<string, mixed> */
    public function execute(): array
    {
        return $this->dashboard->indicators();
    }
}