<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Infra;

use App\ApplicationBase\Database\DatabaseInterface;
use App\Modules\Attachment\Domain\Attachment;
use App\Modules\Attachment\Domain\AttachmentRepository;

final class PdoAttachmentRepository implements AttachmentRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function save(Attachment $attachment): int
    {
        return $this->db->insert('attachments', [
            'ticket_id'     => $attachment->getTicketId(),
            'uploader_id'   => $attachment->getUploaderId(),
            'original_name' => $attachment->getOriginalName(),
            'storage_name'  => $attachment->getStorageName(),
            'mime_type'     => $attachment->getMimeType(),
            'size_bytes'    => $attachment->getSizeBytes(),
        ]);
    }

    public function findById(int $id): ?Attachment
    {
        $row = $this->db->fetchOne('SELECT * FROM attachments WHERE id = :id', ['id' => $id], ['id']);
        return $row === null ? null : Attachment::fromState($row);
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM attachments WHERE id = :id', ['id' => $id], ['id']);
    }

    public function findByTicketId(int $ticketId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM attachments WHERE ticket_id = :ticket_id ORDER BY created_at DESC, id DESC',
            ['ticket_id' => $ticketId],
            ['ticket_id'],
        );

        return array_map(static fn (array $row): Attachment => Attachment::fromState($row), $rows);
    }
}