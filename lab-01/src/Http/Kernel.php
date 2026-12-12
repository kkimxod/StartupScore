<?php
declare(strict_types=1);

namespace App\Http;

use App\Domain\Criterion;
use App\Domain\ScoreCalculator;
use InvalidArgumentException;

final class Kernel
{
    /**
     * @param array<string,mixed> $query
     * @return array{0:int,1:string,2:string}
     */
    public function handle(string $method, string $path, array $query = []): array
    {
        if ($method !== 'GET') {
            return $this->json(405, ['error' => 'Метод не поддерживается']);
        }

        return match ($path) {
            '/health' => $this->json(200, ['status' => 'ok', 'php' => PHP_VERSION, 'timestamp' => date(DATE_ATOM)]),
            '/about' => $this->about(),
            '/score' => $this->score($query),
            default => $this->json(404, ['error' => 'Страница не найдена']),
        };
    }

    /** @return array{0:int,1:string,2:string} */
    private function about(): array
    {
        $html = '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>StartupScore</title></head><body>'
            . '<h1>StartupScore</h1><p>Оценка инвестиционной привлекательности IT-стартапов методом взвешенных сумм.</p><ul>';
        foreach (Criterion::cases() as $c) {
            $html .= '<li>' . htmlspecialchars($c->label(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . ' — ' . $c->defaultWeight() . '</li>';
        }
        return [200, 'text/html; charset=utf-8', $html . '</ul></body></html>'];
    }

    /**
     * @param array<string,mixed> $query
     * @return array{0:int,1:string,2:string}
     */
    private function score(array $query): array
    {
        try {
            $result = (new ScoreCalculator())->calculate($query);
        } catch (InvalidArgumentException $e) {
            return $this->json(400, ['error' => $e->getMessage()]);
        }
        return $this->json(200, $result);
    }

    /**
     * @param array<string,mixed> $data
     * @return array{0:int,1:string,2:string}
     */
    private function json(int $status, array $data): array
    {
        return [$status, 'application/json; charset=utf-8', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)];
    }
}
