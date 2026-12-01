<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Application\Search;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SearchTicketsController
{
    public function __construct(private readonly SearchTicketsUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        /** @var \App\ApplicationBase\Auth\AuthenticatedUser $actor */
        $actor = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        return ApiResponse::paginated($response, $this->useCase->execute($request, $actor));
    }
}