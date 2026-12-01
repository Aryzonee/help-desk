<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

/**
 * Conflito de estado/regra de negócio (HTTP 409).
 */
final class ConflictException extends ApiException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 409);
    }
}