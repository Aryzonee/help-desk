<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

use RuntimeException;

class ApiException extends RuntimeException
{
    private array $errors;

    public function __construct(
        string $message,
        int $statusCode = 400,
        array $errors = [],
    ) {
        parent::__construct($message, $statusCode);
        $this->errors = $errors;
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}