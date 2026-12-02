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
    /** Tipo real (detectado pelo conteúdo) => extensão gravada no disco. */
    private const ALLOWED_TYPES = [
        'image/png'        => 'png',
        'image/jpeg'       => 'jpg',
        'image/gif'        => 'gif',
        'image/webp'       => 'webp',
        'application/pdf'  => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/plain'       => 'txt',
        'text/csv'         => 'csv',
        'application/zip'  => 'zip',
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

        // o Content-Type e o nome vêm do cliente e podem mentir: o tipo é lido do conteúdo
        $tmpPath  = (string) $file->getStream()->getMetadata('uri');
        $mimeType = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
        if (!isset(self::ALLOWED_TYPES[$mimeType])) {
            throw new ValidationException(['file' => 'Tipo de arquivo não permitido.'], 'Tipo de arquivo não permitido.');
        }

        // extensão sai do tipo real, nunca do nome enviado (evita gravar .php/.html no disco)
        $storageName = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_TYPES[$mimeType];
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