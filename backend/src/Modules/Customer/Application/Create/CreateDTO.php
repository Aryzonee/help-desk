<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Create;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Validator\Validator;

class CreateDTO extends DTOAbstract
{
    public string $name;
    public string $email;
    public string $document;
    #[OptionalAttribute]
    public ?string $phone = null;

    #[OptionalAttribute]
    public ?string $password = null;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 3)->maxLength('name', 150);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->required('document')->cpfCnpj('document');
        $validator->optional('phone')->string('phone')->maxLength('phone', 20);
        $validator->optional('password')->string('password')->minLength('password', 8)->maxLength('password', 72);

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
