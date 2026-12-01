<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

/**
 * Recurso não encontrado (HTTP 404).
 */
final class NotFoundException extends ApiException
{
    public function __construct(string $message = 'Recurso não encontrado.')
    {
        parent::__construct($message, 404);
    }
}