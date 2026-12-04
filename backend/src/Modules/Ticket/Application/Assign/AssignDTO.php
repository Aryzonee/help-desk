<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Assign;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Validator\Validator;

class AssignDTO extends DTOAbstract
{
    public int $id;

    public int $assignedTo;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('assigned_to')->integer('assigned_to')->min('assigned_to', 1);

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
