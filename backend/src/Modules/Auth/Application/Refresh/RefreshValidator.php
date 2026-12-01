<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Refresh;

use App\ApplicationBase\Validator\Validator;

final class RefreshValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('refresh_token')->string('refresh_token');

        return $validator;
    }
}