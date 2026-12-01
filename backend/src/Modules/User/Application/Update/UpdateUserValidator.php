<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Update;

use App\ApplicationBase\Validator\Validator;
use App\Modules\User\Domain\UserRole;

final class UpdateUserValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 3)->maxLength('name', 120);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->optional('password')->string('password')->minLength('password', 8)->maxLength('password', 72);
        $validator->required('role')->inArray('role', UserRole::values());

        return $validator;
    }
}