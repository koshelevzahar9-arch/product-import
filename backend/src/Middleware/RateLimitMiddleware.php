<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Entity\RateLimitHit;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

final class RateLimitMiddleware
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function assert(ServerRequestInterface $request, int $limit = 10, int $windowSeconds = 60): ?ResponseInterface
    {
        $ip = $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown';
        $since = (new DateTimeImmutable())->modify('-' . $windowSeconds . ' seconds');
        $count = (int) $this->em->createQueryBuilder()
            ->select('COUNT(r.id)')
            ->from(RateLimitHit::class, 'r')
            ->where('r.ip = :ip')
            ->andWhere('r.hitAt >= :since')
            ->setParameter('ip', $ip)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
        if ($count >= $limit) {
            $response = new Response();
            $response->getBody()->write(json_encode(['error' => 'Too many import requests'], JSON_UNESCAPED_UNICODE));

            return $response->withHeader('Content-Type', 'application/json')->withStatus(429);
        }
        $this->em->persist(new RateLimitHit((string) $ip));
        $this->em->flush();

        return null;
    }
}
