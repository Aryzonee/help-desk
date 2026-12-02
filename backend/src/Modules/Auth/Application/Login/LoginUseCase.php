<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Login;

use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Auth\JwtService;
use App\ApplicationBase\Exceptions\ApiException;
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

    // bcrypt do mesmo custo do PasswordHasher: e-mail inexistente leva o mesmo tempo que senha errada
    private const DUMMY_HASH = '$2y$10$TMFE2MbcqQXQsTSgt9GybuWs9tztGNqypjCnEywIexfCtJlMngDL2';

    private const MAX_FAILURES_PER_EMAIL = 5;
    // shortcut: IP vem de REMOTE_ADDR; atrás de proxy/balanceador todos compartilham o IP dele, então ler o IP real do proxy antes de publicar assim
    private const MAX_FAILURES_PER_IP = 20;
    private const WINDOW_MINUTES = 15;

    public function execute(LoginRequestDto $dto, ?string $ipAddress = null): AuthTokenPair
    {
        $failures = $this->audit->recentLoginFailures($dto->email, $ipAddress, self::WINDOW_MINUTES);
        if ($failures['email'] >= self::MAX_FAILURES_PER_EMAIL || $failures['ip'] >= self::MAX_FAILURES_PER_IP) {
            throw new ApiException('Muitas tentativas de login. Aguarde 15 minutos e tente novamente.', 429);
        }

        $user = $this->users->findByEmail($dto->email);
        $passwordOk = $this->passwordHasher->verify($dto->password, $user?->getPasswordHash() ?? self::DUMMY_HASH);

        if ($user === null || !$passwordOk) {
            $this->audit->log(null, 'auth.login_failed', 'user', null, ['email' => $dto->email], $ipAddress);
            throw new UnauthorizedException('Credenciais inválidas.');
        }

        if (!$user->isActive()) {
            throw new ForbiddenException('Usuário inativo. Contate o administrador.');
        }

        $authenticated = new AuthenticatedUser($user->getId(), $user->getName(), $user->getEmail(), $user->getRole()->value);

        $this->audit->log($user->getId(), 'auth.login', 'user', (string) $user->getId(), [], $ipAddress);

        return AuthTokenPair::fromTokens(
            accessToken: $this->jwt->issueAccessToken($authenticated, $user->getPasswordHash()),
            refreshToken: $this->jwt->issueRefreshToken($authenticated, $user->getPasswordHash()),
        );
    }
}