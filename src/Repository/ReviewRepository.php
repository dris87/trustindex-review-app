<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\CompanyStats;
use App\Dto\RatingDistribution;
use App\Entity\Review;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Query logic for {@see Review} entities.
 *
 * @author Lamos András <lamos.andras@gmail.com>
 * @copyright © 2026 Lamos András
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
     * Reviews for the public list, newest first, with an optional case-insensitive
     * company-name search.
     *
     * @return Review[]
     */
    public function findForList(?string $search = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->orderBy('r.createdAt', 'DESC');

        $term = null === $search ? '' : trim($search);
        if ('' !== $term) {
            // LIKE treats % and _ as wildcards, so escape them (and the escape
            // character itself) to search for the literal text the user typed.
            // The ESCAPE clause needs a string literal in DQL (not a parameter).
            $pattern = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';

            $qb->andWhere("LOWER(r.companyName) LIKE :search ESCAPE '\\'")
                ->setParameter('search', $pattern);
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
     * Rating distribution for one company (how many reviews per star level),
     * computed in the database with GROUP BY rating.
     */
    public function getRatingDistribution(string $companyName): RatingDistribution
    {
        /** @var array<array{rating: int|string, count: int|string}> $rows */
        $rows = $this->createQueryBuilder('r')
            ->select('r.rating AS rating')
            ->addSelect('COUNT(r.id) AS count')
            ->andWhere('r.companyName = :name')
            ->setParameter('name', $companyName)
            ->groupBy('r.rating')
            ->getQuery()
            ->getArrayResult();

        return RatingDistribution::fromRows($rows);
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
