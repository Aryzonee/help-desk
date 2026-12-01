<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Refresh;

use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class RefreshController
{
    public function __construct(
        private readonly RefreshUseCase $useCase,
        private readonly RefreshValidator $validator,
    ) {
    }

    public function __invoke(Request $request, Response $response): Response
    {
        /** @var array<string, mixed> $data */
        $data = (array) $request->getParsedBody();

        $validator = $this->validator->validate($data);
        if ($validator->fails()) {
            throw $validator->exception();
        }

        $pair = $this->useCase->execute(RefreshRequestDto::fromArray($data));

        return ApiResponse::ok($response, $pair->toArray());
    }
}