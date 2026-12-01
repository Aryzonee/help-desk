<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Activate;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ActivateCategoryController
{
    public function __construct(private readonly ActivateCategoryUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response, int $id): Response
    {
        /** @var \App\ApplicationBase\Auth\AuthenticatedUser $actor */
        $actor = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        $this->useCase->execute($id, $actor);

        return ApiResponse::noContent($response);
    }
}
