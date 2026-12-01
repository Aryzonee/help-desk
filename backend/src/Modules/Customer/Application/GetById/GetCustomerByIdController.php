<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\GetById;

use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class GetCustomerByIdController
{
    public function __construct(private readonly GetCustomerByIdUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response, int $id): Response
    {
        return ApiResponse::ok($response, $this->useCase->execute($id)->toArray());
    }
}