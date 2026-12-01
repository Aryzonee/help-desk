<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\Upload;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class UploadAttachmentController
{
    public function __construct(
        private readonly UploadAttachmentUseCase $useCase,
        private readonly UploadAttachmentValidator $validator,
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        /** @var array<string, mixed> $data */
        $data   = $request->getParsedBody() ?: [];
        $files  = $request->getUploadedFiles();

        $validator = $this->validator->validate($data);
        if ($validator->fails()) {
            throw $validator->exception();
        }

        /** @var \App\ApplicationBase\Auth\AuthenticatedUser $actor */
        $actor = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        $attachment = $this->useCase->execute(UploadAttachmentRequestDto::fromArray($data, $files), $actor);

        return ApiResponse::created($response, $attachment->toArray());
    }
}