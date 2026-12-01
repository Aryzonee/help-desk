<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Domain;

interface AttachmentRepository
{
    public function save(Attachment $attachment): int;

    public function findById(int $id): ?Attachment;

    public function delete(int $id): void;

    /** @return list<Attachment> */
    public function findByTicketId(int $ticketId): array;
}