<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

/**
 * Estados de um chamado, com a máquina de transição válida.
 * A regra de negócio mora no enum: um estado só muda se a transição for permitida.
 */
enum TicketStatus: string
{
    case OPEN = 'open';
    case IN_PROGRESS = 'in_progress';
    case WAITING_CUSTOMER = 'waiting_customer';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    public function canTransitionTo(self $target): bool
    {
        /** @var list<self> $allowed */
        $allowed = match ($this) {
            self::OPEN            => [self::IN_PROGRESS, self::WAITING_CUSTOMER, self::RESOLVED, self::CLOSED],
            self::IN_PROGRESS     => [self::OPEN, self::WAITING_CUSTOMER, self::RESOLVED, self::CLOSED],
            self::WAITING_CUSTOMER=> [self::OPEN, self::IN_PROGRESS, self::RESOLVED, self::CLOSED],
            self::RESOLVED        => [self::OPEN, self::IN_PROGRESS, self::WAITING_CUSTOMER, self::CLOSED],
            self::CLOSED          => [self::OPEN],
        };

        return in_array($target, $allowed, true);
    }

    public function label(): string
    {
        return match ($this) {
            self::OPEN             => 'Aberto',
            self::IN_PROGRESS      => 'Em andamento',
            self::WAITING_CUSTOMER => 'Aguardando cliente',
            self::RESOLVED         => 'Resolvido',
            self::CLOSED           => 'Fechado',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}