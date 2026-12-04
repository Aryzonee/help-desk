<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

final class UnauthorizedException extends ApiException
{
    public function __construct(string $message = 'Não autenticado.')
    {
        parent::__construct($message, 401);
    }
}