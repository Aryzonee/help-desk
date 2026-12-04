<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Update;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Validator\Validator;

class UpdateDTO extends DTOAbstract
{
    public int $id;
    public string $name;
    #[OptionalAttribute]
    public ?string $description = null;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 2)->maxLength('name', 100);
        $validator->optional('description')->string('description')->maxLength('description', 255);

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
