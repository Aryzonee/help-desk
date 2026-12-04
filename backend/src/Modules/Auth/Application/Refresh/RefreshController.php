<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Refresh;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Auth\AuthenticatedUser;
use App\ApplicationBase\Auth\JwtService;
use App\ApplicationBase\Exceptions\UnauthorizedException;
use App\Modules\Auth\Domain\AuthTokenPair;
use App\Modules\User\Domain\User;
use Psr\Http\Message\ResponseInterface;

class RefreshController extends ControllerAbstract
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function run(RefreshDTO $dto): ResponseInterface
    {
        $claims = $this->jwt->decode($dto->refreshToken);

        if (($claims['type'] ?? '') !== 'refresh') {
            throw new UnauthorizedException('Tipo de token inválido.');
        }

        $user = User::getById((int) $claims['sub']);
        if ($user === null || !$user->isActive()) {
            throw new UnauthorizedException('Usuário não encontrado ou inativo.');
        }

        if (!$this->jwt->matchesPassword($claims, $user->getPasswordHash())) {
            throw new UnauthorizedException('Sessão encerrada: a senha foi alterada. Entre novamente.');
        }

        $authenticated = new AuthenticatedUser($user->getId(), $user->getName(), $user->getEmail(), $user->getRole()->value);

        $pair = AuthTokenPair::fromTokens(
            accessToken: $this->jwt->issueAccessToken($authenticated, $user->getPasswordHash()),
            refreshToken: $this->jwt->issueRefreshToken($authenticated, $user->getPasswordHash()),
        );

        return $this->replyRequest($pair->toArray());
    }
}
