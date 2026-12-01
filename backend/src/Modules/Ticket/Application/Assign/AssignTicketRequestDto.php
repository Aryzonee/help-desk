<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Assign;

final class AssignTicketRequestDto
{
    private function __construct(public readonly int $analystId)
    {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self((int) ($data['assigned_to'] ?? 0));
    }
}