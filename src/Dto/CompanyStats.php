<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * Aggregated review statistics for a single company.
 *
 * An immutable value object returned by ReviewRepository::getCompanyStatistics().
 * Using a typed DTO instead of a raw array gives the templates and tests a clear,
 * self-documenting contract (and lets us compute the rounded average in one place).
 */
final readonly class CompanyStats
{
    public function __construct(
        public string $companyName,
        public int $reviewCount,
        public float $averageRating,
    ) {
    }

    /**
     * Build from a raw aggregate row (as returned by the DBAL/DQL query).
     *
     * @param array{companyName: string, reviewCount: int|string, averageRating: float|string|null} $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['companyName'],
            (int) $row['reviewCount'],
            round((float) $row['averageRating'], 2),
        );
    }
}
