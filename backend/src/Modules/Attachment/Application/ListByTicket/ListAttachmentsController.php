<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\ListByTicket;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ListAttachmentsController
{
    public function __construct(private readonly ListAttachmentsUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response, int $ticketId): Response
    {
        /** @var \App\ApplicationBase\Auth\AuthenticatedUser $actor */
        $actor = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        return ApiResponse::ok($response, $this->useCase->execute($ticketId, $actor));
    }
}