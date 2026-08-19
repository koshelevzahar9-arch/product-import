<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'rate_limits')]
class RateLimitHit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $ip = '';

    #[ORM\Column]
    private DateTimeImmutable $hitAt;

    public function __construct(string $ip)
    {
        $this->ip = $ip;
        $this->hitAt = new DateTimeImmutable();
    }
}
