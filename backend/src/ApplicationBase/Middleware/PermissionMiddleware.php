<?php

declare(strict_types=1);

namespace App\ApplicationBase\Middleware;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\UnauthorizedException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

final class PermissionMiddleware implements MiddlewareInterface
{
    private readonly array $allowedRoles;

    public function __construct(string ...$allowedRoles)
    {
        $this->allowedRoles = $allowedRoles;
    }

    public function process(Request $request, Handler $handler): Response
    {
        $user = $request->getAttribute(AuthMiddleware::AUTH_USER_ATTRIBUTE);

        if (!$user instanceof AuthenticatedUser) {
            throw new UnauthorizedException('Não autenticado.');
        }

        if (!in_array($user->role, $this->allowedRoles, true)) {
            throw new ForbiddenException('Sem permissão para este recurso.');
        }

        return $handler->handle($request);
    }
}