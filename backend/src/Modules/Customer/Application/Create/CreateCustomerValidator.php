<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Create;

use App\ApplicationBase\Validator\Validator;

final class CreateCustomerValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 3)->maxLength('name', 150);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->required('document')->regex('document', '/^\d{11}$|^\d{14}$/');
        $validator->optional('phone')->string('phone')->maxLength('phone', 20);
        $validator->optional('password')->string('password')->minLength('password', 8)->maxLength('password', 72);

        return $validator;
    }
}