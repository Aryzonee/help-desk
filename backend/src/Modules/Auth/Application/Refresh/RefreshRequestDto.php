<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Refresh;

final class RefreshRequestDto
{
    private function __construct(public readonly string $refreshToken)
    {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self((string) ($data['refresh_token'] ?? ''));
    }
}