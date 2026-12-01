<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Login;

use App\ApplicationBase\Response\ApiResponse;
use App\ApplicationBase\Validator\Validator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class LoginController
{
    public function __construct(
        private readonly LoginUseCase $useCase,
        private readonly LoginValidator $validator,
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

        $dto = LoginRequestDto::fromArray($data);
        $ip  = $request->getServerParams()['REMOTE_ADDR'] ?? null;

        $pair = $this->useCase->execute($dto, $ip);

        return ApiResponse::ok($response, $pair->toArray());
    }
}