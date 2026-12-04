<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Comment;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Validator\Validator;

class CommentDTO extends DTOAbstract
{
    public int $id;
    public string $content;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('content')->string('content')->minLength('content', 2)->maxLength('content', 1000);

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
