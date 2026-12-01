<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

/**
 * Falha de validação de entrada (HTTP 422).
 */
final class ValidationException extends ApiException
{
    /**
     * @param array<int|string, string> $errors
     */
    public function __construct(array $errors, string $message = 'Dados inválidos.')
    {
        parent::__construct($message, 422, $errors);
    }
}