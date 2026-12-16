<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Review;

class WeightedScoreService
{
    /**
     * S = sum(w_i * s_i) / sum(w_i). При нулевой сумме весов — 0.
     *
     * @param float[] $values
     * @param float[] $weights
     */
    public function weightedAverage(array $values, array $weights): float
    {
        $sumWeights = array_sum($weights);

        if ($sumWeights <= 0.0) {
            return 0.0;
        }

        $sum = 0.0;
        foreach ($values as $i => $value) {
            $sum += ($weights[$i] ?? 0.0) * $value;
        }

        return round($sum / $sumWeights, 2);
    }

    /**
     * Считает балл стартапа по одобренным оценкам (вес каждой = 1).
     *
     * @param Review[] $reviews
     */
    public function calculateForReviews(array $reviews): float
    {
        $values = [];
        $weights = [];

        foreach ($reviews as $review) {
            if ($review instanceof Review && $review->status === "approved") {
                $values[] = (float) $review->rating;
                $weights[] = 1.0;
            }
        }

        return $this->weightedAverage($values, $weights);
    }
}
