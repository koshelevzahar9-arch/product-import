<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ImportJob;
use Doctrine\ORM\EntityManagerInterface;

final class ImportJobRepository
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function find(int $id): ?ImportJob
    {
        return $this->em->find(ImportJob::class, $id);
    }

    public function save(ImportJob $job): void
    {
        $this->em->persist($job);
        $this->em->flush();
    }

    public function latest(): ?ImportJob
    {
        /** @var ImportJob|null $job */
        $job = $this->em->createQueryBuilder()
            ->select('j')
            ->from(ImportJob::class, 'j')
            ->orderBy('j.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $job;
    }
}
