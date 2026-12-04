<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Create;

use App\ApplicationBase\Abstracts\DTOAbstract;
use App\ApplicationBase\Attributes\OptionalAttribute;
use App\ApplicationBase\Validator\Validator;
use App\Modules\Ticket\Domain\TicketPriority;

class CreateDTO extends DTOAbstract
{
    public string $subject;
    public string $description;

    #[OptionalAttribute]
    public ?int $customerId = null;
    #[OptionalAttribute]
    public ?int $categoryId = null;
    public TicketPriority $priority;
    #[OptionalAttribute]
    public ?\DateTimeImmutable $dueAt = null;

    public static function validate(array $data): void
    {
        $validator = new Validator($data);
        $validator->required('subject')->string('subject')->minLength('subject', 3)->maxLength('subject', 200);
        $validator->required('description')->string('description')->minLength('description', 4)->maxLength('description', 5000);
        $validator->optional('customer_id')->integer('customer_id')->min('customer_id', 1);
        $validator->optional('category_id')->integer('category_id')->min('category_id', 1);
        $validator->required('priority')->inArray('priority', TicketPriority::values());
        $validator->optional('due_at')->date('due_at');

        if ($validator->fails()) {
            throw $validator->exception();
        }
    }
}
