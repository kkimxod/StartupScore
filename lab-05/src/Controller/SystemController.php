<?php
declare(strict_types=1);

namespace App\Controller;

use App\Domain\Criterion;
use App\Domain\ScoreCalculator;
use InvalidArgumentException;

final class SystemController extends AbstractController
{
    public function health(array $params, array $query, array $post): array
    {
        return $this->json(200, ['status' => 'ok', 'php' => PHP_VERSION, 'timestamp' => date(DATE_ATOM)]);
    }

    public function about(array $params, array $query, array $post): array
    {
        return $this->render('О системе', 'about', ['criteria' => Criterion::cases()]);
    }

    public function score(array $params, array $query, array $post): array
    {
        try {
            $result = (new ScoreCalculator())->calculate($query);
        } catch (InvalidArgumentException $e) {
            return $this->json(400, ['error' => $e->getMessage()]);
        }
        return $this->json(200, $result);
    }

    public function notFound(string $path): array
    {
        return str_starts_with($path, '/api/')
            ? $this->json(404, ['error' => 'Страница не найдена'])
            : $this->error(404, 'Страница не найдена.');
    }

    /** @param list<string> $allowed */
    public function methodNotAllowed(array $allowed): array
    {
        $response = $this->json(405, ['error' => 'Метод не поддерживается', 'allowed' => $allowed]);
        $response[3] = ['Allow' => implode(', ', $allowed)];
        return $response;
    }

    public function unavailable(string $path): array
    {
        $message = 'База данных недоступна. Проверьте настройки подключения (.env) и импорт sql/schema.sql и sql/seed.sql.';
        return str_starts_with($path, '/api/')
            ? $this->json(503, ['error' => $message])
            : $this->error(503, $message);
    }
}
