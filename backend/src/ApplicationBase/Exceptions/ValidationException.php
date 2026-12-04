<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

final class ValidationException extends ApiException
{
    public function __construct(array $errors, string $message = 'Dados inválidos.')
    {
        parent::__construct($message, 422, $errors);
    }
}