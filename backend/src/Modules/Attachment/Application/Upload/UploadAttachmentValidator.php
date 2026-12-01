<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Upload;

use App\ApplicationBase\Validator\Validator;

final class UploadAttachmentValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('ticket_id')->integer('ticket_id')->min('ticket_id', 1);

        return $validator;
    }
}