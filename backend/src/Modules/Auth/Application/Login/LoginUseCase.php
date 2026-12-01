<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Login;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Auth\JwtService;
use App\ApplicationBase\Exceptions\ForbiddenException;
use App\ApplicationBase\Exceptions\UnauthorizedException;
use App\ApplicationBase\Security\PasswordHasher;
use App\Modules\Auth\Domain\AuthTokenPair;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: autenticar usuário por e-mail/senha e emitir tokens JWT.
 */
final class LoginUseCase
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $passwordHasher,
        private readonly JwtService $jwt,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(LoginRequestDto $dto, ?string $ipAddress = null): AuthTokenPair
    {
        $user = $this->users->findByEmail($dto->email);

        if ($user === null || !$this->passwordHasher->verify($dto->password, $user->getPasswordHash())) {
            $this->audit->log(null, 'auth.login_failed', 'user', null, ['email' => $dto->email], $ipAddress);
            throw new UnauthorizedException('Credenciais inválidas.');
        }

        if (!$user->isActive()) {
            throw new ForbiddenException('Usuário inativo. Contate o administrador.');
        }

        $authenticated = new AuthenticatedUser($user->getId(), $user->getName(), $user->getEmail(), $user->getRole()->value);

        $this->audit->log($user->getId(), 'auth.login', 'user', (string) $user->getId(), [], $ipAddress);

        return AuthTokenPair::fromTokens(
            accessToken: $this->jwt->issueAccessToken($authenticated),
            refreshToken: $this->jwt->issueRefreshToken($authenticated),
        );
    }
}