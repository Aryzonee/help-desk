<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Create;

use App\ApplicationBase\Validator\Validator;
use App\Modules\Ticket\Domain\TicketPriority;

final class CreateTicketValidator
{
    /** @param array<string, mixed> $data */
    public function validate(array $data): Validator
    {
        $validator = new Validator($data);
        $validator->required('subject')->string('subject')->minLength('subject', 3)->maxLength('subject', 200);
        $validator->required('description')->string('description')->minLength('description', 4)->maxLength('description', 5000);
        $validator->optional('customer_id')->integer('customer_id')->min('customer_id', 1);
        $validator->optional('category_id')->integer('category_id')->min('category_id', 1);
        $validator->required('priority')->inArray('priority', TicketPriority::values());
        $validator->optional('due_at')->date('due_at');

        return $validator;
    }
}