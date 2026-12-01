<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Update;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class UpdateCustomerController
{
    public function __construct(
        private readonly UpdateCustomerUseCase $useCase,
        private readonly UpdateCustomerValidator $validator,
    ) {
    }

    public function __invoke(Request $request, Response $response, int $id): Response
    {
        /** @var array<string, mixed> $data */
        $data = (array) $request->getParsedBody();

        $validator = $this->validator->validate($data);
        if ($validator->fails()) {
            throw $validator->exception();
        }

        /** @var \App\ApplicationBase\Auth\AuthenticatedUser $actor */
        $actor = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        $customer = $this->useCase->execute(UpdateCustomerRequestDto::fromArray($data, $id), $actor);

        return ApiResponse::ok($response, $customer->toArray());
    }
}