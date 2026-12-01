<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Update;

use App\ApplicationBase\Validator\Validator;

final class UpdateCategoryValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 2)->maxLength('name', 100);
        $validator->optional('description')->string('description')->maxLength('description', 255);

        return $validator;
    }
}