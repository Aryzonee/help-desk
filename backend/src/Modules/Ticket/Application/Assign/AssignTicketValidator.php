<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Assign;

use App\ApplicationBase\Validator\Validator;

final class AssignTicketValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('assigned_to')->integer('assigned_to')->min('assigned_to', 1);

        return $validator;
    }
}