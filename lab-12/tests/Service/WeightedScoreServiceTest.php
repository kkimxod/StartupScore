<?php
declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Criterion;
use App\Entity\Evaluation;
use App\Entity\EvaluationScore;
use App\Service\WeightedScoreService;
use PHPUnit\Framework\TestCase;

final class WeightedScoreServiceTest extends TestCase
{
    private function evaluation(array $rows): Evaluation
    {
        $evaluation = new Evaluation();
        foreach ($rows as [$weight, $score]) {
            $criterion = new Criterion();
            $criterion->weight = $weight;
            $criterion->maxScore = 10;

            $row = new EvaluationScore();
            $row->evaluation = $evaluation;
            $row->criterion = $criterion;
            $row->score = $score;
            $evaluation->scores->add($row);
        }

        return $evaluation;
    }

    public function testWeightedAverage(): void
    {
        $evaluation = $this->evaluation([[2.5, 8], [2.0, 7], [1.5, 9], [3.0, 6]]);

        $total = (new WeightedScoreService())->recalculate($evaluation);

        self::assertEqualsWithDelta(7.28, $total, 0.001);
        self::assertEqualsWithDelta(7.28, $evaluation->totalScore, 0.001);
    }

    public function testZeroWeightsGiveZero(): void
    {
        $evaluation = $this->evaluation([[0.0, 9], [0.0, 5]]);

        self::assertSame(0.0, (new WeightedScoreService())->recalculate($evaluation));
    }

    public function testEmptyEvaluationGivesZero(): void
    {
        self::assertSame(0.0, (new WeightedScoreService())->recalculate(new Evaluation()));
    }
}
