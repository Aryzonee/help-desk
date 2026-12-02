<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Download;

use App\ApplicationBase\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class DownloadAttachmentController
{
    public function __construct(private readonly DownloadAttachmentUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response, int $id): Response
    {
        /** @var \App\ApplicationBase\Auth\AuthenticatedUser $actor */
        $actor = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        $file = $this->useCase->execute($id, $actor);

        $safeName = rawurlencode($file['file_name']);

        $response->getBody()->write($file['contents']);

        return $response
            ->withHeader('Content-Type', $file['mime_type'] . '; charset=utf-8')
            ->withHeader('Content-Disposition', "attachment; filename*=UTF-8''" . $safeName)
            ->withHeader('Content-Length', (string) strlen($file['contents']))
            // anexos antigos guardam o tipo declarado pelo cliente: o navegador não deve adivinhar outro
            ->withHeader('X-Content-Type-Options', 'nosniff');
    }
}