<?php
declare(strict_types=1);

namespace App\Controller;

use App\Domain\AnalyticsService;
use App\Domain\Criterion;
use App\Http\Session;
use App\Repository\StartupRepositoryInterface;
use App\Security\Auth;
use App\View\View;

/**
 * Страницы аналитики: сводка, сравнение и выгрузка в CSV.
 * Данные только читаются, поэтому вход не требуется.
 */
final class AnalyticsController extends AbstractController
{
    private readonly AnalyticsService $analytics;

    public function __construct(
        View $view,
        Session $session,
        private readonly StartupRepositoryInterface $startups,
        ?Auth $auth = null,
    ) {
        parent::__construct($view, $session, $auth);
        $this->analytics = new AnalyticsService();
    }

    public function index(array $params, array $query, array $post): array
    {
        $rows = $this->startups->ranking();

        return $this->render('Аналитика', 'analytics', [
            'summary' => $this->analytics->summary($rows),
            'categories' => $this->analytics->byCategory($rows),
            'distribution' => $this->analytics->ratingDistribution($rows),
            'top' => $this->analytics->top($rows),
        ]);
    }

    public function compare(array $params, array $query, array $post): array
    {
        $all = $this->startups->ranking();
        // Форма присылает ids[] как массив, а ссылка может прислать "1,2" строкой.
        $rawIds = $query['ids'] ?? '';
        $ids = $this->parseIds(is_array($rawIds) ? implode(',', array_map('strval', $rawIds)) : (string) $rawIds);
        $selected = $this->analytics->compare($all, $ids);

        return $this->render('Сравнение стартапов', 'compare', [
            'all' => $all,
            'selected' => $selected,
            'ids' => implode(',', array_map(static fn (array $r) => (int) $r['id'], $selected)),
            'criteria' => Criterion::cases(),
        ]);
    }

    public function export(array $params, array $query, array $post): array
    {
        $rows = $this->startups->ranking();

        // Точка с запятой удобна для Excel с русской локалью.
        $lines = ['Название;Категория;Год;Балл;Оценка'];
        foreach ($rows as $row) {
            $lines[] = implode(';', [
                $this->csvCell((string) $row['name']),
                $this->csvCell((string) $row['category']),
                (int) $row['founded_year'],
                number_format((float) $row['score'], 2, ',', ''),
                (string) $row['rating'],
            ]);
        }

        return [200, 'text/csv; charset=utf-8', implode("\r\n", $lines), [
            'Content-Disposition' => 'attachment; filename="startups.csv"',
        ]];
    }

    public function api(array $params, array $query, array $post): array
    {
        $rows = $this->startups->ranking();
        return $this->json(200, [
            'summary' => $this->analytics->summary($rows),
            'byCategory' => $this->analytics->byCategory($rows),
            'ratingDistribution' => $this->analytics->ratingDistribution($rows),
        ]);
    }

    /** @return list<int> */
    private function parseIds(string $raw): array
    {
        $ids = [];
        foreach (explode(',', $raw) as $part) {
            $id = filter_var(trim($part), FILTER_VALIDATE_INT);
            if ($id !== false && $id > 0) {
                $ids[] = $id;
            }
        }
        return array_values(array_unique($ids));
    }

    /** Если в названии есть ; или кавычки, оборачиваем в кавычки по правилам CSV. */
    private function csvCell(string $value): string
    {
        return str_contains($value, ';') || str_contains($value, '"')
            ? '"' . str_replace('"', '""', $value) . '"'
            : $value;
    }
}
