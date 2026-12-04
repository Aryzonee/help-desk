<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Create;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Validator\Validator;

class CreateDTO extends DTOAbstract
{
    public string $name;
    #[OptionalAttribute]
    public ?string $description = null;

    #[OptionalAttribute]
    public ?int $parentId = null;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 2)->maxLength('name', 100);
        $validator->optional('description')->string('description')->maxLength('description', 255);
        $validator->optional('parent_id')->integer('parent_id')->min('parent_id', 1);

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
