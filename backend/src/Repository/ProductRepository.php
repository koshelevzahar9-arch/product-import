<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

final class ProductRepository
{
    /** @var EntityRepository<Product> */
    private EntityRepository $inner;

    public function __construct(private readonly EntityManagerInterface $em)
    {
        $this->inner = $em->getRepository(Product::class);
    }

    public function find(int $id): ?Product
    {
        return $this->inner->find($id);
    }

    public function findByExternalCode(string $code): ?Product
    {
        return $this->inner->findOneBy(['externalCode' => $code]);
    }

    /**
     * @return array{items: list<Product>, total: int, page: int, limit: int, pages: int}
     */
    public function search(string $name, ?float $priceMin, ?float $priceMax, int $page, int $limit): array
    {
        $page = max(1, $page);
        $limit = min(100, max(1, $limit));

        $qb = $this->em->createQueryBuilder()
            ->from(Product::class, 'p')
            ->select('p');

        if ($name !== '') {
            $qb->andWhere('LOWER(p.name) LIKE :name')->setParameter('name', '%' . mb_strtolower($name) . '%');
        }
        if ($priceMin !== null) {
            $qb->andWhere('p.price >= :min')->setParameter('min', number_format($priceMin, 2, '.', ''));
        }
        if ($priceMax !== null) {
            $qb->andWhere('p.price <= :max')->setParameter('max', number_format($priceMax, 2, '.', ''));
        }

        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(p.id)')->getQuery()->getSingleScalarResult();

        /** @var list<Product> $items */
        $items = $qb->orderBy('p.id', 'ASC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => (int) max(1, (int) ceil($total / $limit)),
        ];
    }

    public function save(Product $product): void
    {
        $this->em->persist($product);
    }

    public function remove(Product $product): void
    {
        $this->em->remove($product);
    }
}
