<?php

declare(strict_types=1);

namespace App\ApplicationBase\Middleware;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Auth\JwtService;
use App\ApplicationBase\Exceptions\UnauthorizedException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * Valida o token JWT (Authorization: Bearer ...) e anexa o usuário
 * autenticado à request como atributo `auth_user`.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public const AUTH_USER_ATTRIBUTE = 'auth_user';

    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        $header = $request->getHeaderLine('Authorization');

        if (!preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
            throw new UnauthorizedException('Token não informado.');
        }

        $claims = $this->jwt->decode($matches[1]);

        if (($claims['type'] ?? '') !== 'access') {
            throw new UnauthorizedException('Tipo de token inválido.');
        }

        $user = AuthenticatedUser::fromClaims($claims);

        return $handler->handle($request->withAttribute(self::AUTH_USER_ATTRIBUTE, $user));
    }
}