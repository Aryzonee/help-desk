<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Refresh;

use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Auth\JwtService;
use App\ApplicationBase\Exceptions\UnauthorizedException;
use App\Modules\Auth\Domain\AuthTokenPair;
use App\Modules\User\Domain\UserRepository;

/**
 * Caso de uso: renovar o access token a partir do refresh token.
 */
final class RefreshUseCase
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly UserRepository $users,
    ) {
    }

    public function execute(RefreshRequestDto $dto): AuthTokenPair
    {
        $claims = $this->jwt->decode($dto->refreshToken);

        if (($claims['type'] ?? '') !== 'refresh') {
            throw new UnauthorizedException('Tipo de token inválido.');
        }

        $user = $this->users->findById((int) $claims['sub']);

        if ($user === null || !$user->isActive()) {
            throw new UnauthorizedException('Usuário não encontrado ou inativo.');
        }

        if (!$this->jwt->matchesPassword($claims, $user->getPasswordHash())) {
            throw new UnauthorizedException('Sessão encerrada: a senha foi alterada. Entre novamente.');
        }

        $authenticated = new AuthenticatedUser($user->getId(), $user->getName(), $user->getEmail(), $user->getRole()->value);

        return AuthTokenPair::fromTokens(
            accessToken: $this->jwt->issueAccessToken($authenticated, $user->getPasswordHash()),
            refreshToken: $this->jwt->issueRefreshToken($authenticated, $user->getPasswordHash()),
        );
    }
}