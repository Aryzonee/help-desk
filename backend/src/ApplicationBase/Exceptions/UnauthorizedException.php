<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

/**
 * Não autenticado (HTTP 401).
 */
final class UnauthorizedException extends ApiException
{
    public function __construct(string $message = 'Não autenticado.')
    {
        parent::__construct($message, 401);
    }
}