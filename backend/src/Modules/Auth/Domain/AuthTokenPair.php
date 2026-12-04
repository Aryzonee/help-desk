<?php

declare(strict_types=1);

namespace App\Modules\Auth\Domain;

final class AuthTokenPair
{
    private function __construct(
        public readonly string $accessToken,
        public readonly string $refreshToken,
        public readonly string $tokenType,
        public readonly int $expiresIn,
    ) {
    }

    public static function fromTokens(string $accessToken, string $refreshToken): self
    {
        return new self($accessToken, $refreshToken, 'Bearer', 3600);
    }

    public function toArray(): array
    {
        return [
            'access_token'  => $this->accessToken,
            'refresh_token' => $this->refreshToken,
            'token_type'    => $this->tokenType,
            'expires_in'    => $this->expiresIn,
        ];
    }
}