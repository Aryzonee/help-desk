<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

/**
 * Autenticado, porém sem permissão para o recurso (HTTP 403).
 */
final class ForbiddenException extends ApiException
{
    public function __construct(string $message = 'Sem permissão para este recurso.')
    {
        parent::__construct($message, 403);
    }
}