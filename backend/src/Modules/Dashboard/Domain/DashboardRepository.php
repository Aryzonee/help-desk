<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Domain;

/**
 * Porta dos indicadores exibidos no dashboard.
 */
interface DashboardRepository
{
    /** @return array<string, mixed> */
    public function indicators(): array;
}