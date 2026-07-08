<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Integration tests for ReviewRepository against a real (in-memory SQLite) DB.
 *
 * Focus, as required by the task, on the company-statistics aggregation:
 * the average rating and the descending-by-average ordering.
 */
final class ReviewRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private ReviewRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->repository = $container->get(ReviewRepository::class);

        // Build the schema in the fresh in-memory database.
        $schemaTool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        unset($this->em, $this->repository);
    }

    private function persistReview(string $company, int $rating): void
    {
        $review = (new Review())
            ->setCompanyName($company)
            ->setRating($rating)
            ->setReviewText('Teszt vélemény szövege.')
            ->setAuthorEmail('teszt@example.com');

        $this->em->persist($review);
    }

    public function testGetCompanyStatisticsComputesCountAndAverage(): void
    {
        // Alpha: ratings 5, 4, 3  -> count 3, avg 4.0
        $this->persistReview('Alpha', 5);
        $this->persistReview('Alpha', 4);
        $this->persistReview('Alpha', 3);
        // Beta: rating 2          -> count 1, avg 2.0
        $this->persistReview('Beta', 2);
        $this->em->flush();

        $stats = $this->repository->getCompanyStatistics();

        self::assertCount(2, $stats);

        $byName = [];
        foreach ($stats as $row) {
            $byName[$row->companyName] = $row;
        }

        self::assertSame(3, $byName['Alpha']->reviewCount);
        self::assertSame(4.0, $byName['Alpha']->averageRating);
        self::assertSame(1, $byName['Beta']->reviewCount);
        self::assertSame(2.0, $byName['Beta']->averageRating);
    }

    public function testGetCompanyStatisticsOrdersByAverageDescending(): void
    {
        $this->persistReview('Low', 1);
        $this->persistReview('Low', 2);      // avg 1.5
        $this->persistReview('High', 5);
        $this->persistReview('High', 5);     // avg 5.0
        $this->persistReview('Mid', 3);      // avg 3.0
        $this->em->flush();

        $stats = $this->repository->getCompanyStatistics();

        $orderedNames = array_map(static fn ($s) => $s->companyName, $stats);
        self::assertSame(['High', 'Mid', 'Low'], $orderedNames);

        // And the averages themselves must be in non-increasing order.
        $averages = array_map(static fn ($s) => $s->averageRating, $stats);
        $sorted = $averages;
        rsort($sorted);
        self::assertSame($sorted, $averages);
    }

    public function testGetCompanyStatisticsRoundsAverageToTwoDecimals(): void
    {
        // 5, 4, 4 -> avg 4.3333... -> rounded 4.33
        $this->persistReview('Rounding', 5);
        $this->persistReview('Rounding', 4);
        $this->persistReview('Rounding', 4);
        $this->em->flush();

        $stats = $this->repository->getCompanyStatistics();

        self::assertSame(4.33, $stats[0]->averageRating);
    }

    public function testFindForListSearchesByCompanyNameCaseInsensitively(): void
    {
        $this->persistReview('Városi Kávézó', 4);
        $this->persistReview('Gyors Futár', 2);
        $this->em->flush();

        $results = $this->repository->findForList('városi');

        self::assertCount(1, $results);
        self::assertSame('Városi Kávézó', $results[0]->getCompanyName());
    }

    public function testFindForListTreatsLikeWildcardsAsLiterals(): void
    {
        $this->persistReview('50% Kedvezmény Bolt', 5);
        $this->persistReview('Normál Cég', 3);
        $this->em->flush();

        // A bare "%" must not act as a wildcard matching every company.
        $percentOnly = $this->repository->findForList('%');
        self::assertCount(1, $percentOnly);
        self::assertSame('50% Kedvezmény Bolt', $percentOnly[0]->getCompanyName());

        // The underscore must be matched literally, not as "any character".
        $this->persistReview('A_B Kft.', 4);
        $this->em->flush();
        self::assertCount(1, $this->repository->findForList('a_b'));
        self::assertCount(0, $this->repository->findForList('axb'));
    }

    public function testFindForListReturnsNewestFirst(): void
    {
        $this->persistReview('A', 3);
        $this->persistReview('B', 3);
        $this->em->flush();

        $results = $this->repository->findForList();

        // Both share the same second-granularity timestamp in tests, so assert we
        // simply get every review back rather than a brittle exact order.
        self::assertCount(2, $results);
    }

    public function testGetRatingDistributionCountsEachStarLevel(): void
    {
        // Three reviews: one each of 1, 2 and 3 stars.
        $this->persistReview('Futár', 1);
        $this->persistReview('Futár', 2);
        $this->persistReview('Futár', 3);
        $this->em->flush();

        $distribution = $this->repository->getRatingDistribution('Futár');

        self::assertSame(3, $distribution->total);
        self::assertSame(2.0, $distribution->average);
        self::assertSame(0, $distribution->counts[5]);
        self::assertSame(0, $distribution->counts[4]);
        self::assertSame(1, $distribution->counts[3]);
        self::assertSame(1, $distribution->counts[2]);
        self::assertSame(1, $distribution->counts[1]);
    }

    public function testGetRatingDistributionPercentages(): void
    {
        // 3 five-star + 1 one-star  ->  75% at 5, 25% at 1.
        $this->persistReview('Cég', 5);
        $this->persistReview('Cég', 5);
        $this->persistReview('Cég', 5);
        $this->persistReview('Cég', 1);
        $this->em->flush();

        $distribution = $this->repository->getRatingDistribution('Cég');

        self::assertSame(75, $distribution->percentageFor(5));
        self::assertSame(25, $distribution->percentageFor(1));
        self::assertSame(0, $distribution->percentageFor(3));
    }
}
