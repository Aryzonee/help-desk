<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Login;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Validator\Validator;

class LoginDTO extends DTOAbstract
{
    public string $email;
    public string $password;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->required('password')->string('password')->maxLength('password', 255);

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
