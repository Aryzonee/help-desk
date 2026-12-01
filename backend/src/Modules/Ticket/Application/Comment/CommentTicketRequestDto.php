<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Comment;

final class CommentTicketRequestDto
{
    private function __construct(public readonly string $content)
    {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self((string) ($data['content'] ?? ''));
    }
}