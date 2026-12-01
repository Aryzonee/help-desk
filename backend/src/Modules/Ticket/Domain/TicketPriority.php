<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

enum TicketPriority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case URGENT = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::LOW    => 'Baixa',
            self::MEDIUM => 'Média',
            self::HIGH   => 'Alta',
            self::URGENT => 'Urgente',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $priority): string => $priority->value, self::cases());
    }
}