<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Comment;

use App\ApplicationBase\Validator\Validator;

final class CommentTicketValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('content')->string('content')->minLength('content', 2)->maxLength('content', 1000);

        return $validator;
    }
}