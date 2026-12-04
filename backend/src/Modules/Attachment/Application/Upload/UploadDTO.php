<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Upload;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Validator\Validator;

class UploadDTO extends DTOAbstract
{
    public int $ticketId;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('ticket_id')->integer('ticket_id')->min('ticket_id', 1);

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
