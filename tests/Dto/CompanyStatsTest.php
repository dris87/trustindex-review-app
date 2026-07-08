<?php

declare(strict_types=1);

namespace App\Tests\Dto;

use App\Dto\CompanyStats;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the CompanyStats value object — in particular that the average
 * is rounded consistently, regardless of the raw type coming from the database.
 */
final class CompanyStatsTest extends TestCase
{
    public function testConstructorStoresValues(): void
    {
        $stats = new CompanyStats('Acme Kft.', 3, 4.5);

        self::assertSame('Acme Kft.', $stats->companyName);
        self::assertSame(3, $stats->reviewCount);
        self::assertSame(4.5, $stats->averageRating);
    }

    public function testFromRowCastsAndRoundsAverage(): void
    {
        // SQLite/DBAL return aggregate values as strings; fromRow must cast them.
        $stats = CompanyStats::fromRow([
            'companyName' => 'Gyors Futár Zrt.',
            'reviewCount' => '4',
            'averageRating' => '3.6666666666667',
        ]);

        self::assertSame('Gyors Futár Zrt.', $stats->companyName);
        self::assertSame(4, $stats->reviewCount);
        self::assertSame(3.67, $stats->averageRating);
    }

    public function testFromRowRoundsHalfUp(): void
    {
        $stats = CompanyStats::fromRow([
            'companyName' => 'Teszt',
            'reviewCount' => 2,
            'averageRating' => 4.125,
        ]);

        self::assertSame(4.13, $stats->averageRating);
    }

    public function testFromRowHandlesNullAverageAsZero(): void
    {
        $stats = CompanyStats::fromRow([
            'companyName' => 'Üres',
            'reviewCount' => 0,
            'averageRating' => null,
        ]);

        self::assertSame(0.0, $stats->averageRating);
    }
}
