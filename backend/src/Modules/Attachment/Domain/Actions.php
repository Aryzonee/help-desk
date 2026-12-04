<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Domain;

use App\Modules\Attachment\Infra\AttachmentRepository;

trait Actions
{
    public static function getById(int $id): ?self
    {
        return AttachmentRepository::getById($id);
    }

    public static function getByTicketId(int $ticketId): array
    {
        return AttachmentRepository::getByTicketId($ticketId);
    }

    public function save(): int
    {
        return AttachmentRepository::save($this);
    }
}
