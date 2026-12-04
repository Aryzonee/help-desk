<?php

declare(strict_types=1);

namespace App\ApplicationBase\Exceptions;

final class DomainException extends ApiException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 422);
    }
}