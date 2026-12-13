<?php
declare(strict_types=1);

namespace App\Tests;

use App\Domain\ScoreCalculator;
use PHPUnit\Framework\TestCase;

/** Проверяет, что баллы в sql/seed.sql совпадают с расчётом ScoreCalculator. */
final class SeedConsistencyTest extends TestCase
{
    public function testSeedScoresMatchCalculator(): void
    {
        $sql = (string) file_get_contents(__DIR__ . '/../sql/seed.sql');
        $pattern = '/^\((\d+), (\d+), (\d+), (\d+), (\d+), (\d+), (\d+), (\d+), ([\d.]+), \'([A-D])\'\)[,;]$/m';
        $count = preg_match_all($pattern, $sql, $matches, PREG_SET_ORDER);
        self::assertGreaterThanOrEqual(10, $count);

        $calc = new ScoreCalculator();
        $keys = ['financial', 'market', 'team', 'innovation', 'competitiveness', 'scalability', 'risk'];
        foreach ($matches as $m) {
            $values = array_combine($keys, array_map('floatval', array_slice($m, 2, 7)));
            $result = $calc->calculate($values);
            self::assertEqualsWithDelta((float) $m[9], $result['score'], 0.011, "startup_id {$m[1]}");
            self::assertSame($m[10], $result['rating'], "startup_id {$m[1]}");
        }
    }
}
