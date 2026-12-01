<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Login;

use App\ApplicationBase\Validator\Validator;

final class LoginValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->required('password')->string('password')->maxLength('password', 255);

        return $validator;
    }
}