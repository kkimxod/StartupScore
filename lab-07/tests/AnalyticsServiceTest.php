<?php
declare(strict_types=1);

namespace App\Tests;

use App\Domain\AnalyticsService;
use PHPUnit\Framework\TestCase;

final class AnalyticsServiceTest extends TestCase
{
    private function rows(): array
    {
        return [
            ['id' => 1, 'name' => 'Alpha', 'category' => 'FinTech', 'score' => 90.0, 'rating' => 'A', 'financial' => 90.0],
            ['id' => 2, 'name' => 'Beta', 'category' => 'AI', 'score' => 80.0, 'rating' => 'A', 'financial' => 80.0],
            ['id' => 3, 'name' => 'Gamma', 'category' => 'AI', 'score' => 60.0, 'rating' => 'B', 'financial' => 60.0],
            ['id' => 4, 'name' => 'Delta', 'category' => 'Health', 'score' => 50.0, 'rating' => 'C', 'financial' => 50.0],
        ];
    }

    public function testSummary(): void
    {
        $s = (new AnalyticsService())->summary($this->rows());
        self::assertSame(4, $s['count']);
        self::assertEqualsWithDelta(70.0, $s['average'], 0.001);
        self::assertSame('Alpha', $s['best']['name']);
        self::assertSame('Delta', $s['worst']['name']);
    }

    public function testEmptySummary(): void
    {
        $s = (new AnalyticsService())->summary([]);
        self::assertSame(0, $s['count']);
        self::assertEqualsWithDelta(0.0, $s['average'], 0.001);
        self::assertNull($s['best']);
    }

    public function testByCategorySortedDesc(): void
    {
        $c = (new AnalyticsService())->byCategory($this->rows());
        self::assertSame('FinTech', $c[0]['category']);
        self::assertEqualsWithDelta(90.0, $c[0]['average'], 0.001);
        // AI: (80+60)/2 = 70
        self::assertSame('AI', $c[1]['category']);
        self::assertEqualsWithDelta(70.0, $c[1]['average'], 0.001);
        self::assertSame(2, $c[1]['count']);
    }

    public function testRatingDistribution(): void
    {
        self::assertSame(['A' => 2, 'B' => 1, 'C' => 1, 'D' => 0], (new AnalyticsService())->ratingDistribution($this->rows()));
    }

    public function testCompareKeepsRequestedOrder(): void
    {
        $res = (new AnalyticsService())->compare($this->rows(), [3, 1, 999]);
        self::assertSame(['Gamma', 'Alpha'], array_column($res, 'name'));
    }
}
