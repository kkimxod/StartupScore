<?php
declare(strict_types=1);

namespace App\Http;

use App\Domain\Criterion;
use App\Domain\ScoreCalculator;
use App\Repository\StartupRepositoryInterface;
use App\View\View;
use InvalidArgumentException;
use PDOException;

final class Kernel
{
    public function __construct(
        private readonly StartupRepositoryInterface $startups,
        private readonly View $view = new View(),
    ) {
    }

    /** @return array{0:int,1:string,2:string} статус, Content-Type, тело */
    public function handle(string $method, string $path, array $query = []): array
    {
        if ($method !== 'GET') {
            return $this->json(405, ['error' => 'Метод не поддерживается']);
        }

        try {
            return $this->route($path, $query);
        } catch (PDOException) {
            $message = 'База данных недоступна. Проверьте настройки подключения (.env) и импорт sql/schema.sql и sql/seed.sql.';
            return str_starts_with($path, '/api/')
                ? $this->json(503, ['error' => $message])
                : $this->view->page('Ошибка', 'error', ['code' => 503, 'message' => $message], 503);
        }
    }

    private function route(string $path, array $query): array
    {
        if ($path === '/') {
            return $this->home($query);
        }
        if ($path === '/health') {
            return $this->json(200, ['status' => 'ok', 'php' => PHP_VERSION, 'timestamp' => date(DATE_ATOM)]);
        }
        if ($path === '/about') {
            return $this->view->page('О системе', 'about', ['criteria' => Criterion::cases()]);
        }
        if ($path === '/score') {
            return $this->score($query);
        }
        if ($path === '/api/startups') {
            return $this->json(200, ['data' => $this->startups->ranking()]);
        }
        if (preg_match('#^/api/startups/(\d+)$#', $path, $m) === 1) {
            $row = $this->startups->find((int) $m[1]);
            return $row === null ? $this->json(404, ['error' => 'Стартап не найден']) : $this->json(200, ['data' => $row]);
        }
        if (preg_match('#^/startups/(\d+)$#', $path, $m) === 1) {
            return $this->startup((int) $m[1]);
        }

        return str_starts_with($path, '/api/')
            ? $this->json(404, ['error' => 'Страница не найдена'])
            : $this->view->page('Не найдено', 'error', ['code' => 404, 'message' => 'Страница не найдена.'], 404);
    }

    private function home(array $query): array
    {
        $all = $this->startups->ranking();
        $categories = array_values(array_unique(array_column($all, 'category')));
        sort($categories);

        $selected = isset($query['category']) && is_string($query['category']) ? $query['category'] : '';
        $rows = $selected === ''
            ? $all
            : array_values(array_filter($all, static fn (array $r) => $r['category'] === $selected));

        $count = count($all);
        $stats = [
            'count' => $count,
            'average' => $count > 0 ? round(array_sum(array_column($all, 'score')) / $count, 2) : 0.0,
            'top' => $count > 0 ? $all[0] : null,
            'categories' => count($categories),
        ];

        return $this->view->page('Рейтинг стартапов', 'home', [
            'rows' => $rows,
            'categories' => $categories,
            'selected' => $selected,
            'stats' => $stats,
        ]);
    }

    private function startup(int $id): array
    {
        $row = $this->startups->find($id);
        if ($row === null) {
            return $this->view->page('Не найдено', 'error', ['code' => 404, 'message' => 'Стартап не найден.'], 404);
        }
        $calc = (new ScoreCalculator())->calculate($row);

        return $this->view->page($row['name'], 'startup', ['startup' => $row, 'calc' => $calc]);
    }

    private function score(array $query): array
    {
        try {
            $result = (new ScoreCalculator())->calculate($query);
        } catch (InvalidArgumentException $e) {
            return $this->json(400, ['error' => $e->getMessage()]);
        }
        return $this->json(200, $result);
    }

    private function json(int $status, array $data): array
    {
        return [$status, 'application/json; charset=utf-8', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)];
    }
}
