<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Domain;

/**
 * Entidade de domínio: Anexo de chamado.
 */
final class Attachment
{
    private function __construct(
        private readonly int $id,
        private readonly int $ticketId,
        private readonly int $uploaderId,
        private readonly string $originalName,
        private readonly string $storageName,
        private readonly string $mimeType,
        private readonly int $sizeBytes,
        private readonly \DateTimeImmutable $createdAt,
    ) {
    }

    public static function create(
        int $ticketId,
        int $uploaderId,
        string $originalName,
        string $storageName,
        string $mimeType,
        int $sizeBytes,
    ): self {
        return new self(0, $ticketId, $uploaderId, $originalName, $storageName, $mimeType, $sizeBytes, new \DateTimeImmutable());
    }

    /** @param array<string, mixed> $state */
    public static function fromState(array $state): self
    {
        return new self(
            (int) $state['id'],
            (int) $state['ticket_id'],
            (int) $state['uploader_id'],
            (string) $state['original_name'],
            (string) $state['storage_name'],
            (string) $state['mime_type'],
            (int) $state['size_bytes'],
            new \DateTimeImmutable((string) $state['created_at']),
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTicketId(): int
    {
        return $this->ticketId;
    }

    public function getUploaderId(): int
    {
        return $this->uploaderId;
    }

    public function getStorageName(): string
    {
        return $this->storageName;
    }

    public function getOriginalName(): string
    {
        return $this->originalName;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getSizeBytes(): int
    {
        return $this->sizeBytes;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'ticket_id'     => $this->ticketId,
            'uploader_id'   => $this->uploaderId,
            'original_name' => $this->originalName,
            'mime_type'     => $this->mimeType,
            'size_bytes'    => $this->sizeBytes,
            'created_at'    => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}