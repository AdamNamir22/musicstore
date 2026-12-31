<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findFeatured(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.featured = :featured')
            ->setParameter('featured', true)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByCategory(int $categoryId): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.category = :categoryId')
            ->setParameter('categoryId', $categoryId)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function search(string $query): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.name LIKE :query OR p.description LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findWithFilters(?int $categoryId = null, ?string $sortBy = 'newest'): array
    {
        return $this->searchWithFilters('', $categoryId, $sortBy);
    }

    public function searchWithFilters(string $searchQuery, ?int $categoryId = null, ?string $sortBy = 'newest'): array
    {
        $qb = $this->createQueryBuilder('p');
        if ($searchQuery !== '') {
            $qb->where('p.name LIKE :query OR p.description LIKE :query')
                ->setParameter('query', '%'.$searchQuery.'%');
        }
        if ($categoryId) {
            $qb->andWhere('p.category = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }

        [$column, $direction] = match ($sortBy) {
            'price_low' => ['p.price', 'ASC'],
            'price_high' => ['p.price', 'DESC'],
            'name_asc' => ['p.name', 'ASC'],
            'name_desc' => ['p.name', 'DESC'],
            default => ['p.createdAt', 'DESC'],
        };

        return $qb->orderBy($column, $direction)->addOrderBy('p.id', 'ASC')->getQuery()->getResult();
    }
}
