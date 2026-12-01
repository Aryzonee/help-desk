<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Close;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class CloseTicketController
{
    public function __construct(private readonly CloseTicketUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response, int $id): Response
    {
        /** @var \App\ApplicationBase\Auth\AuthenticatedUser $actor */
        $actor = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        $ticket = $this->useCase->execute($id, $actor);

        return ApiResponse::ok($response, $ticket);
    }
}