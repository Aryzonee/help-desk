<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Create;

use App\ApplicationBase\Validator\Validator;

final class CreateCategoryValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 2)->maxLength('name', 100);
        $validator->optional('description')->string('description')->maxLength('description', 255);
        $validator->optional('parent_id')->integer('parent_id')->min('parent_id', 1);

        return $validator;
    }
}