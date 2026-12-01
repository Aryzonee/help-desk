<?php

declare(strict_types=1);

namespace App\Modules\Customer\Application\Create;

use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Response\ApiResponse;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class CreateCustomerController
{
    public function __construct(
        private readonly CreateCustomerUseCase $useCase,
        private readonly CreateCustomerValidator $validator,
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

        /** @var \App\ApplicationBase\Auth\AuthenticatedUser $actor */
        $actor = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        $customer = $this->useCase->execute(CreateCustomerRequestDto::fromArray($data), $actor);

        return ApiResponse::created($response, $customer->toArray());
    }
}