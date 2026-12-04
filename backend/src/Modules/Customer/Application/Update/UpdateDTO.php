<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Update;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Validator\Validator;

class UpdateDTO extends DTOAbstract
{
    public int $id;
    public string $name;
    public string $email;
    #[OptionalAttribute]
    public ?string $phone = null;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 3)->maxLength('name', 150);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->optional('phone')->string('phone')->maxLength('phone', 20);

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
