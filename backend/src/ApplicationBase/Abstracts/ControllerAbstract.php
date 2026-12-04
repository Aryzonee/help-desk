<?php

declare(strict_types=1);

namespace App\ApplicationBase\Abstracts;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\UnauthorizedException;
use App\ApplicationBase\Middleware\AuthMiddleware;
use App\ApplicationBase\Response\ApiResponse;
use App\ApplicationBase\Response\Page;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

abstract class ControllerAbstract
{
    protected ServerRequestInterface $request;
    protected ResponseInterface $response;

    final public function setHttpContext(ServerRequestInterface $request, ResponseInterface $response): void
    {
        $this->request  = $request;
        $this->response = $response;
    }

    protected function replyRequest(mixed $body = null, int $status = 200): ResponseInterface
    {
        return match (true) {
            $status === 204      => ApiResponse::noContent($this->response),
            $status === 201      => ApiResponse::created($this->response, $body),
            $body instanceof Page => ApiResponse::paginated($this->response, $body),
            default              => ApiResponse::ok($this->response, $body),
        };
    }

    protected function getAuthUser(): AuthenticatedUser
    {
        $user = $this->request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);
        if (!$user instanceof AuthenticatedUser) {
            throw new UnauthorizedException('Não autenticado.');
        }

        return $user;
    }

    protected function getQueryFiltersFromDTO(DTOAbstract $dto): array
    {
        return get_object_vars($dto);
    }
}
