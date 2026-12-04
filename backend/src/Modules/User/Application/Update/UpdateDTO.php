<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Update;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Validator\Validator;
use App\Modules\User\Domain\UserRole;

class UpdateDTO extends DTOAbstract
{
    public int $id;
    public string $name;
    public string $email;

    #[OptionalAttribute]
    public ?string $password = null;
    public UserRole $role;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('name')->string('name')->minLength('name', 3)->maxLength('name', 120);
        $validator->required('email')->email('email')->maxLength('email', 190);
        $validator->optional('password')->string('password')->minLength('password', 8)->maxLength('password', 72);
        $validator->required('role')->inArray('role', UserRole::values());

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
