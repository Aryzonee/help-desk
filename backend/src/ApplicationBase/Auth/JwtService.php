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

    public function issueAccessToken(AuthenticatedUser $user, string $passwordHash): string
    {
        return $this->encode($user, 'access', $this->accessTtl, $passwordHash);
    }

    public function issueRefreshToken(AuthenticatedUser $user, string $passwordHash): string
    {
        return $this->encode($user, 'refresh', $this->refreshTtl, $passwordHash);
    }

    /**
     * Marca derivada do hash da senha atual: trocar a senha muda a marca e invalida
     * todos os tokens já emitidos. HMAC para o hash nunca sair do servidor.
     */
    public function passwordStamp(string $passwordHash): string
    {
        return substr(hash_hmac('sha256', $passwordHash, $this->secret), 0, 16);
    }

    /** @param array<string, mixed> $claims */
    public function matchesPassword(array $claims, string $passwordHash): bool
    {
        return hash_equals($this->passwordStamp($passwordHash), (string) ($claims['pwv'] ?? ''));
    }

    /**
     * Valida o token e devolve os claims.
     *
     * @return array<string, mixed>
     */
    public function decode(string $token): array
    {
        try {
            $claims = (array) JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (\Throwable) {
            throw new UnauthorizedException('Token inválido ou expirado.');
        }

        // a biblioteca não confere emissor/público; sem isso um token de outro sistema com o mesmo segredo passaria
        if (($claims['iss'] ?? null) !== $this->issuer || ($claims['aud'] ?? null) !== $this->audience) {
            throw new UnauthorizedException('Token inválido ou expirado.');
        }

        return $claims;
    }

    private function encode(AuthenticatedUser $user, string $type, int $ttl, string $passwordHash): string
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
            'pwv'   => $this->passwordStamp($passwordHash),
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }
}