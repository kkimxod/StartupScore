<?php
declare(strict_types=1);

namespace App\Service;

use App\Entity\Evaluation;

final class WeightedScoreService
{
    public function calculate(array $items): float
    {
        $weightSum = 0.0;
        $weightedSum = 0.0;

        foreach ($items as $item) {
            $weight = (float) ($item['weight'] ?? 0.0);
            $score = (float) ($item['score'] ?? 0.0);

            $weightSum += $weight;
            $weightedSum += $weight * $score;
        }

        if ($weightSum <= 0.0) {
            return 0.0;
        }

        return round($weightedSum / $weightSum, 2);
    }

    public function calculateForEvaluation(Evaluation $evaluation): float
    {
        $items = [];

        foreach ($evaluation->scores as $score) {
            if ($score->criterion === null) {
                continue;
            }

            $items[] = [
                'weight' => $score->criterion->weight,
                'score' => $score->score,
            ];
        }

        return $this->calculate($items);
    }

    public function recalculate(Evaluation $evaluation): float
    {
        $total = $this->calculateForEvaluation($evaluation);

        $evaluation->totalScore = $total;
        $evaluation->updatedAt = new \DateTimeImmutable();

        return $total;
    }
}
