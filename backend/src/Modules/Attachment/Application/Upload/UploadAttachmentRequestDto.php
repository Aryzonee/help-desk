<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Upload;

use Psr\Http\Message\UploadedFileInterface;

final class UploadAttachmentRequestDto
{
    private function __construct(
        public readonly int $ticketId,
        public readonly ?UploadedFileInterface $file,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $files
     */
    public static function fromArray(array $data, array $files): self
    {
        return new self(
            ticketId: (int) ($data['ticket_id'] ?? 0),
            file: $files['file'] ?? null,
        );
    }
}