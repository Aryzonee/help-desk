<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Update;

use App\ApplicationBase\Validator\Validator;

final class UpdateCustomerValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 3)->maxLength('name', 150);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->optional('phone')->string('phone')->maxLength('phone', 20);

        return $validator;
    }
}