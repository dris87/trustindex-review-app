<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\CompanyStats;
use App\Entity\Review;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Query logic for {@see Review} entities.
 *
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /**
     * Reviews for the public list, newest first, with an optional company-name search.
     *
     * @return Review[]
     */
    public function findForList(?string $search = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->orderBy('r.createdAt', 'DESC');

        if (null !== $search && '' !== trim($search)) {
            $qb->andWhere('LOWER(r.companyName) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower(trim($search)).'%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * All reviews for one company, newest first.
     *
     * @return Review[]
     */
    public function findByCompany(string $companyName): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.companyName = :name')
            ->setParameter('name', $companyName)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Aggregated statistics per company: number of reviews and average rating,
     * ordered by average rating descending (ties broken by review count, then name).
     *
     * This is the core reporting query behind the /companies page.
     *
     * @return CompanyStats[]
     */
    public function getCompanyStatistics(): array
    {
        /** @var array<array{companyName: string, reviewCount: int|string, averageRating: string|float|null}> $rows */
        $rows = $this->createQueryBuilder('r')
            ->select('r.companyName AS companyName')
            ->addSelect('COUNT(r.id) AS reviewCount')
            ->addSelect('AVG(r.rating) AS averageRating')
            ->groupBy('r.companyName')
            ->orderBy('averageRating', 'DESC')
            ->addOrderBy('reviewCount', 'DESC')
            ->addOrderBy('r.companyName', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(CompanyStats::fromRow(...), $rows);
    }
}
