<?php

declare(strict_types=1);

namespace App\ApplicationBase\Middleware;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Auth\JwtService;
use App\ApplicationBase\Database\DatabaseInterface;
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

    public function __construct(
        private readonly JwtService $jwt,
        private readonly DatabaseInterface $db,
    ) {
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

        // o token vale até 1h: confere no banco a cada request para que desativação, troca de
        // perfil e troca de senha tenham efeito imediato, não só no próximo login
        $row = $this->db->fetchOne(
            'SELECT name, email, role, is_active, password_hash FROM users WHERE id = :id',
            ['id' => (int) ($claims['sub'] ?? 0)],
            ['id'],
        );

        if ($row === null || !(bool) $row['is_active']) {
            throw new UnauthorizedException('Usuário inativo ou inexistente.');
        }

        if (!$this->jwt->matchesPassword($claims, (string) $row['password_hash'])) {
            throw new UnauthorizedException('Sessão encerrada: a senha foi alterada. Entre novamente.');
        }

        $user = AuthenticatedUser::fromClaims(['sub' => $claims['sub'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']]);

        return $handler->handle($request->withAttribute(self::AUTH_USER_ATTRIBUTE, $user));
    }
}