<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Review;

/**
 * The rating breakdown for a single company: how many reviews fall on each star
 * level (5 → 1), the total, and the average.
 *
 * Built from a GROUP BY rating query so the database does the counting; the
 * template only reads the ready-made numbers.
 */
final readonly class RatingDistribution
{
    /**
     * @param array<int, int> $counts star level (1–5) => number of reviews
     */
    private function __construct(
        public array $counts,
        public int $total,
        public float $average,
    ) {
    }

    /**
     * @param array<array{rating: int|string, count: int|string}> $rows GROUP BY rating result
     */
    public static function fromRows(array $rows): self
    {
        // Seed every star level so missing ones render as zero, high → low.
        $counts = array_fill_keys(range(Review::RATING_MAX, Review::RATING_MIN), 0);
        $total = 0;
        $weightedSum = 0;

        foreach ($rows as $row) {
            $rating = (int) $row['rating'];
            $count = (int) $row['count'];
            $counts[$rating] = $count;
            $total += $count;
            $weightedSum += $rating * $count;
        }

        return new self($counts, $total, $total > 0 ? $weightedSum / $total : 0.0);
    }

    /**
     * Percentage (0–100, rounded) of reviews at the given star level.
     */
    public function percentageFor(int $stars): int
    {
        if (0 === $this->total) {
            return 0;
        }

        return (int) round($this->counts[$stars] / $this->total * 100);
    }
}
