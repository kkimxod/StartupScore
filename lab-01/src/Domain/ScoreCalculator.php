<?php
declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

/**
 * Метод взвешенных сумм: S = sum(w * r), r - нормализованное значение 0..100.
 */
final class ScoreCalculator
{
    /** @var array<string,float> */
    private array $weights;

    /** @param array<string,float>|null $weights ключ - значение Criterion */
    public function __construct(?array $weights = null)
    {
        if ($weights === null) {
            $weights = [];
            foreach (Criterion::cases() as $c) {
                $weights[$c->value] = $c->defaultWeight();
            }
        }
        foreach (Criterion::cases() as $c) {
            if (!isset($weights[$c->value]) || $weights[$c->value] < 0) {
                throw new InvalidArgumentException("Не задан корректный вес: {$c->value}");
            }
        }
        if (abs(array_sum($weights) - 1.0) > 0.0001) {
            throw new InvalidArgumentException('Сумма весов должна быть равна 1.');
        }
        $this->weights = $weights;
    }

    public function normalize(Criterion $criterion, float $value): float
    {
        if ($value < 0 || $value > 100) {
            throw new InvalidArgumentException("Значение {$criterion->value} должно быть от 0 до 100.");
        }
        return $criterion->isInverse() ? 100.0 - $value : $value;
    }

    /**
     * @param array<string,float|int|string> $values
     * @return array{score: float, rating: string, details: array<string,array{raw: float, normalized: float, weight: float, contribution: float}>}
     */
    public function calculate(array $values): array
    {
        $score = 0.0;
        $details = [];
        foreach (Criterion::cases() as $c) {
            if (!array_key_exists($c->value, $values) || !is_numeric($values[$c->value])) {
                throw new InvalidArgumentException("Нет числового значения: {$c->value}");
            }
            $raw = (float) $values[$c->value];
            $r = $this->normalize($c, $raw);
            $w = $this->weights[$c->value];
            $details[$c->value] = [
                'raw' => $raw,
                'normalized' => $r,
                'weight' => $w,
                'contribution' => round($w * $r, 2),
            ];
            $score += $w * $r;
        }
        $score = round($score, 2);

        return ['score' => $score, 'rating' => self::grade($score), 'details' => $details];
    }

    public static function grade(float $score): string
    {
        return match (true) {
            $score >= 80 => 'A',
            $score >= 65 => 'B',
            $score >= 50 => 'C',
            default => 'D',
        };
    }
}
