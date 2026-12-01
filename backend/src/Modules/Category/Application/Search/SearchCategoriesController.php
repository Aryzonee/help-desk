<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Search;

use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class SearchCategoriesController
{
    public function __construct(private readonly SearchCategoriesUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        return ApiResponse::paginated($response, $this->useCase->execute($request));
    }
}