<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

/**
 * Violação de regra de negócio do domínio (HTTP 422).
 * Lançada pelas entidades quando um estado inválido é solicitado.
 */
final class DomainException extends ApiException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 422);
    }
}