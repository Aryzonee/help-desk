<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Infra;

use App\ApplicationBase\Exceptions\ValidationException;
use App\Modules\Attachment\Domain\StoredFile;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

/**
 * Serviço de upload local (filesystem).
 * Em produção, troque por S3/S3-compatible implementando a mesma porta.
 */
final class LocalFileStorage
{
    private const ALLOWED_MIME_TYPES = [
        'image/png', 'image/jpeg', 'image/gif', 'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain', 'text/csv',
        'application/zip',
    ];

    private const MAX_SIZE = 10485760; // 10 MB

    public function __construct(private readonly string $baseDir)
    {
        if (!is_dir($this->baseDir) && !mkdir($this->baseDir, 0755, true) && !is_dir($this->baseDir)) {
            throw new RuntimeException('Não foi possível criar o diretório de uploads.');
        }
    }

    public function store(UploadedFileInterface $file): StoredFile
    {
        $size = (int) $file->getSize();
        $tooBig = in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $size > self::MAX_SIZE;
        if ($tooBig) {
            throw new ValidationException(['file' => 'Arquivo excede o tamanho máximo de 10 MB.'], 'Arquivo excede o tamanho máximo de 10 MB.');
        }

        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new ValidationException(['file' => 'Falha no upload do arquivo.'], 'Falha no upload do arquivo.');
        }

        $mimeType = (string) $file->getClientMediaType();
        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new ValidationException(['file' => 'Tipo de arquivo não permitido.'], 'Tipo de arquivo não permitido.');
        }

        $extension   = strtolower(pathinfo((string) $file->getClientFilename(), PATHINFO_EXTENSION));
        $storageName = bin2hex(random_bytes(16)) . ($extension !== '' ? '.' . $extension : '');
        $targetPath  = $this->baseDir . DIRECTORY_SEPARATOR . $storageName;

        $file->moveTo($targetPath);

        return new StoredFile(
            storageName: $storageName,
            originalName: (string) $file->getClientFilename(),
            mimeType: $mimeType,
            sizeBytes: $size,
        );
    }

    public function read(string $storageName): string
    {
        $path = $this->path($storageName);

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Não foi possível ler o arquivo.');
        }

        return $contents;
    }

    public function delete(string $storageName): void
    {
        $path = $this->path($storageName);
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function path(string $storageName): string
    {
        $path = realpath($this->baseDir . DIRECTORY_SEPARATOR . $storageName);

        if ($path === false || !str_starts_with($path, realpath($this->baseDir) ?: '')) {
            throw new RuntimeException('Arquivo não encontrado.');
        }

        return $path;
    }
}