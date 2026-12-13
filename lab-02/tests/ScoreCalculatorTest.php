<?php
declare(strict_types=1);

namespace App\Tests;

use App\Domain\Criterion;
use App\Domain\ScoreCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ScoreCalculatorTest extends TestCase
{
    public function testDefaultWeightsSumToOne(): void
    {
        $sum = array_sum(array_map(static fn (Criterion $c) => $c->defaultWeight(), Criterion::cases()));
        self::assertEqualsWithDelta(1.0, $sum, 0.0001);
    }

    public function testAllHundredWithZeroRiskGivesHundred(): void
    {
        $v = array_fill_keys(array_map(static fn ($c) => $c->value, Criterion::cases()), 100);
        $v['risk'] = 0;
        self::assertSame(100.0, (new ScoreCalculator())->calculate($v)['score']);
    }

    public function testRiskIsInverted(): void
    {
        $calc = new ScoreCalculator();
        self::assertSame(100.0, $calc->normalize(Criterion::Risk, 0));
        self::assertSame(20.0, $calc->normalize(Criterion::Risk, 80));
        self::assertSame(80.0, $calc->normalize(Criterion::Market, 80));
    }

    public function testKnownExample(): void
    {
        $r = (new ScoreCalculator())->calculate([
            'financial' => 80, 'market' => 70, 'team' => 60, 'innovation' => 90,
            'competitiveness' => 50, 'scalability' => 40, 'risk' => 30,
        ]);
        self::assertSame(69.0, $r['score']);
        self::assertSame('B', $r['rating']);
    }

    public function testOutOfRangeRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ScoreCalculator())->normalize(Criterion::Team, 101);
    }

    public function testMissingCriterionRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ScoreCalculator())->calculate(['financial' => 50]);
    }

    public function testWeightsMustSumToOne(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ScoreCalculator(array_fill_keys(array_map(static fn ($c) => $c->value, Criterion::cases()), 0.5));
    }
}
