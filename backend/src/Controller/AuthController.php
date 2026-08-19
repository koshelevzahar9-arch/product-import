<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;
use App\Security\JwtService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

final class AuthController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly JwtService $jwt,
    ) {
    }

    public function login(ServerRequestInterface $request): ResponseInterface
    {
        $body = (array) $request->getParsedBody();
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            return $this->json(['error' => 'Неверный логин или пароль'], 401);
        }
        $token = $this->jwt->issue((int) $user->getId(), $user->getEmail());

        return $this->json(['token' => $token, 'email' => $user->getEmail()]);
    }

    public function me(ServerRequestInterface $request): ResponseInterface
    {
        /** @var array<string, mixed> $user */
        $user = $request->getAttribute('user');

        return $this->json($user);
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status = 200): ResponseInterface
    {
        $response = new Response();
        $response->getBody()->write((string) json_encode($data, JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
