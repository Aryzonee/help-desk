<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Infra;

use App\ApplicationBase\Abstracts\RepositoryAbstract;
use App\Modules\Attachment\Domain\Attachment;

final class AttachmentRepository extends RepositoryAbstract
{
    public static function save(Attachment $attachment): int
    {
        return self::insert('attachments', [
            'ticket_id'     => $attachment->getTicketId(),
            'uploader_id'   => $attachment->getUploaderId(),
            'original_name' => $attachment->getOriginalName(),
            'storage_name'  => $attachment->getStorageName(),
            'mime_type'     => $attachment->getMimeType(),
            'size_bytes'    => $attachment->getSizeBytes(),
        ]);
    }

    public static function getById(int $id): ?Attachment
    {
        return self::fetchObject('SELECT * FROM attachments WHERE id = :id', ['id' => $id], Attachment::class, ['id']);
    }

    public static function getByTicketId(int $ticketId): array
    {
        $sql = 'SELECT * FROM attachments WHERE ticket_id = :ticket_id ORDER BY created_at DESC, id DESC';

        return self::fetchMultiObject($sql, ['ticket_id' => $ticketId], Attachment::class, ['ticket_id']);
    }
}
