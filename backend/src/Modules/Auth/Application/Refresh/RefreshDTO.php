<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Refresh;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Validator\Validator;

class RefreshDTO extends DTOAbstract
{
    public string $refreshToken;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('refresh_token')->string('refresh_token');

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
