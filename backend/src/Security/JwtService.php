<?php

declare(strict_types=1);

namespace App\Security;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class JwtService
{
    /** @param array<string, mixed> $settings */
    public function __construct(private readonly array $settings)
    {
    }

    public function issue(int $userId, string $email): string
    {
        $now = time();
        $payload = [
            'sub' => $userId,
            'email' => $email,
            'iat' => $now,
            'exp' => $now + (int) $this->settings['jwt_ttl'],
        ];

        return JWT::encode($payload, (string) $this->settings['jwt_secret'], 'HS256');
    }

    /** @return array{sub: int, email: string} */
    public function parse(string $token): array
    {
        $decoded = JWT::decode($token, new Key((string) $this->settings['jwt_secret'], 'HS256'));

        return [
            'sub' => (int) $decoded->sub,
            'email' => (string) $decoded->email,
        ];
    }
}
