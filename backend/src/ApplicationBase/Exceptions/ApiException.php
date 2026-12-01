<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

use RuntimeException;

/**
 * Base para todas as exceções conhecidas da API.
 * O middleware global de erro converte estas exceções em respostas JSON.
 */
class ApiException extends RuntimeException
{
    /** @var array<int|string, string> */
    private array $errors;

    /**
     * @param array<int|string, string> $errors erros de validação quando houver
     */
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

    /** @return array<int|string, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}