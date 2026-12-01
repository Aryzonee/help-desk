<?php

declare(strict_types=1);

namespace App\Modules\User\Application\Search;

use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SearchUsersController
{
    public function __construct(private readonly SearchUsersUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        $page = $this->useCase->execute($request);

        return ApiResponse::paginated($response, $page);
    }
}