<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Application\Indicators;

use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class IndicatorsController
{
    public function __construct(private readonly IndicatorsUseCase $useCase)
    {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        return ApiResponse::ok($response, $this->useCase->execute());
    }
}