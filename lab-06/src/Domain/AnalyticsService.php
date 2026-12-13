<?php
declare(strict_types=1);

namespace App\Domain;

/**
 * Считает сводные показатели по списку стартапов.
 * Ничего не сохраняет, только читает готовые строки и возвращает числа.
 * Поэтому его легко проверить тестами без базы данных.
 */
final class AnalyticsService
{
    /**
     * Общая сводка: сколько стартапов, средний балл, лучший и худший.
     * Ожидается, что список уже отсортирован по убыванию балла (как ranking()).
     */
    public function summary(array $rows): array
    {
        $count = count($rows);
        $scores = array_column($rows, 'score');
        $average = $count > 0 ? round(array_sum($scores) / $count, 2) : 0.0;

        return [
            'count' => $count,
            'average' => $average,
            'best' => $count > 0 ? $rows[0] : null,
            'worst' => $count > 0 ? $rows[$count - 1] : null,
        ];
    }

    /**
     * Средний балл по каждой категории.
     * Возвращает список, отсортированный от лучшей категории к худшей.
     */
    public function byCategory(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $category = (string) $row['category'];
            if (!isset($groups[$category])) {
                $groups[$category] = ['sum' => 0.0, 'count' => 0];
            }
            $groups[$category]['sum'] += (float) $row['score'];
            $groups[$category]['count']++;
        }

        $result = [];
        foreach ($groups as $category => $g) {
            $result[] = [
                'category' => $category,
                'count' => $g['count'],
                'average' => round($g['sum'] / $g['count'], 2),
            ];
        }

        usort($result, static fn (array $a, array $b) => $b['average'] <=> $a['average']);
        return $result;
    }

    /** Сколько стартапов получили каждую буквенную оценку A, B, C, D. */
    public function ratingDistribution(array $rows): array
    {
        $distribution = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
        foreach ($rows as $row) {
            $rating = (string) ($row['rating'] ?? '');
            if (isset($distribution[$rating])) {
                $distribution[$rating]++;
            }
        }
        return $distribution;
    }

    /** Лучшие N стартапов (список уже отсортирован по баллу). */
    public function top(array $rows, int $limit = 5): array
    {
        return array_slice($rows, 0, max(0, $limit));
    }

    /**
     * Выбрать стартапы для сравнения по их id, сохраняя порядок, в котором их указал пользователь.
     * @param list<int> $ids
     */
    public function compare(array $rows, array $ids): array
    {
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $selected = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $selected[] = $byId[$id];
            }
        }
        return $selected;
    }
}
