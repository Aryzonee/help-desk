<?php

declare(strict_types=1);

namespace App\ApplicationBase\Auth;

use App\ApplicationBase\Exceptions\UnauthorizedException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Emissão e validação de tokens JWT (HS256).
 *
 * - access token:  curto, carrega identidade + role
 * - refresh token: longo, usado para renovar o access token
 */
final class JwtService
{
    public function __construct(
        private readonly string $secret,
        private readonly string $issuer,
        private readonly string $audience,
        private readonly int $accessTtl,
        private readonly int $refreshTtl,
    ) {
    }

    public function issueAccessToken(AuthenticatedUser $user): string
    {
        return $this->encode($user, 'access', $this->accessTtl);
    }

    public function issueRefreshToken(AuthenticatedUser $user): string
    {
        return $this->encode($user, 'refresh', $this->refreshTtl);
    }

    /**
     * Valida o token e devolve os claims.
     *
     * @return array<string, mixed>
     */
    public function decode(string $token): array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, 'HS256'));
            return (array) $decoded;
        } catch (\Throwable) {
            throw new UnauthorizedException('Token inválido ou expirado.');
        }
    }

    private function encode(AuthenticatedUser $user, string $type, int $ttl): string
    {
        $now = time();

        $payload = [
            'iss'   => $this->issuer,
            'aud'   => $this->audience,
            'iat'   => $now,
            'nbf'   => $now,
            'exp'   => $now + $ttl,
            'type'  => $type,
            'sub'   => (string) $user->id,
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => $user->role,
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }
}