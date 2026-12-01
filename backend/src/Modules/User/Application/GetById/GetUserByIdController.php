<?php

declare(strict_types=1);

namespace App\Modules\User\Application\GetById;

use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class GetUserByIdController
{
    public function __construct(private readonly GetUserByIdUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response, int $id): Response
    {
        return ApiResponse::ok($response, $this->useCase->execute($id)->toArray());
    }
}