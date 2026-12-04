<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Create;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Validator\Validator;
use App\Modules\User\Domain\UserRole;

class CreateDTO extends DTOAbstract
{
    public string $name;
    public string $email;
    public string $password;
    public UserRole $role;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 3)->maxLength('name', 120);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->required('password')->string('password')->minLength('password', 8)->maxLength('password', 72);
        $validator->required('role')->inArray('role', UserRole::values());

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
