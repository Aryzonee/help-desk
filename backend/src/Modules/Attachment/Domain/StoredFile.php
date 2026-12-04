<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Domain;

final class StoredFile
{
    public function __construct(
        public readonly string $storageName,
        public readonly string $originalName,
        public readonly string $mimeType,
        public readonly int $sizeBytes,
    ) {
    }
}