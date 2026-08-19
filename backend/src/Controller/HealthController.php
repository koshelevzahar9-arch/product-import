<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Response;

final class HealthController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function health(): ResponseInterface
    {
        $db = true;
        try {
            $this->em->getConnection()->executeQuery('SELECT 1');
        } catch (\Throwable) {
            $db = false;
        }

        return $this->json([
            'status' => $db ? 'ok' : 'degraded',
            'db' => $db,
        ], $db ? 200 : 503);
    }

    public function docs(): ResponseInterface
    {
        $html = '<!doctype html><html><head><title>API</title>
<link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist/swagger-ui.css">
</head><body><div id="swagger"></div>
<script src="https://unpkg.com/swagger-ui-dist/swagger-ui-bundle.js"></script>
<script>SwaggerUIBundle({url:"/api/openapi.yaml",dom_id:"#swagger"})</script>
</body></html>';
        $response = new Response();
        $response->getBody()->write($html);

        return $response->withHeader('Content-Type', 'text/html');
    }

    public function openapi(): ResponseInterface
    {
        $path = dirname(__DIR__, 2) . '/openapi.yaml';
        $response = new Response();
        $response->getBody()->write((string) file_get_contents($path));

        return $response->withHeader('Content-Type', 'application/yaml');
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status = 200): ResponseInterface
    {
        $response = new Response();
        $response->getBody()->write((string) json_encode($data, JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
