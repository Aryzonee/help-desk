<?php

declare(strict_types=1);

namespace App\Modules\Report\Domain;

enum ReportType: string
{
    case BY_STATUS = 'by_status';
    case BY_PRIORITY = 'by_priority';
    case BY_CATEGORY = 'by_category';
    case BY_ANALYST = 'by_analyst';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::BY_STATUS   => 'Por status',
            self::BY_PRIORITY => 'Por prioridade',
            self::BY_CATEGORY => 'Por categoria',
            self::BY_ANALYST  => 'Por analista',
        };
    }
}