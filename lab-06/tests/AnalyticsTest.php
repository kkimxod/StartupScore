<?php
declare(strict_types=1);

namespace App\Tests;

use App\Http\Kernel;
use App\Http\Session;
use App\Repository\InMemoryStartupRepository;
use App\Repository\InMemoryUserRepository;
use PHPUnit\Framework\TestCase;

final class AnalyticsTest extends TestCase
{
    private function kernel(): Kernel
    {
        $rows = [];
        foreach ([
            [1, 'Alpha', 'FinTech', 90.0, 'A'],
            [2, 'Beta', 'AI', 80.0, 'A'],
            [3, 'Gamma', 'AI', 60.0, 'B'],
            [4, 'Delta', 'Health', 50.0, 'C'],
        ] as [$id, $name, $cat, $score, $rating]) {
            $rows[] = [
                'id' => $id, 'category_id' => $id, 'name' => $name, 'category' => $cat, 'description' => 'Описание',
                'founded_year' => 2021, 'website' => 'https://example.test', 'is_demo' => 1,
                'financial' => 70.0, 'market' => 70.0, 'team' => 70.0, 'innovation' => 70.0,
                'competitiveness' => 70.0, 'scalability' => 70.0, 'risk' => 30.0,
                'score' => $score, 'rating' => $rating,
            ];
        }
        $store = [];
        return new Kernel(new InMemoryStartupRepository($rows), new Session($store), null, new InMemoryUserRepository([]));
    }

    public function testAnalyticsPage(): void
    {
        [$status, $type, $body] = $this->kernel()->handle('GET', '/analytics');
        self::assertSame(200, $status);
        self::assertStringContainsString('text/html', $type);
        self::assertStringContainsString('Средний балл по категориям', $body);
        self::assertStringContainsString('Alpha', $body);
    }

    public function testAnalyticsApi(): void
    {
        [$status, , $body] = $this->kernel()->handle('GET', '/api/analytics');
        self::assertSame(200, $status);
        $data = json_decode($body, true);
        self::assertSame(4, $data['summary']['count']);
        self::assertEqualsWithDelta(70.0, $data['summary']['average'], 0.001);
        self::assertSame(2, $data['ratingDistribution']['A']);
    }

    public function testCompareSelectsTwo(): void
    {
        [$status, , $body] = $this->kernel()->handle('GET', '/compare', ['ids' => '1,3']);
        self::assertSame(200, $status);
        self::assertStringContainsString('Alpha', $body);
        self::assertStringContainsString('Gamma', $body);
        // В списке выбора видны все стартапы, поэтому проверяем, что сравнение построено (нет подсказки).
        self::assertStringNotContainsString('Выберите минимум два стартапа', $body);
    }

    public function testCompareWarnsWhenLessThanTwo(): void
    {
        [, , $body] = $this->kernel()->handle('GET', '/compare', ['ids' => '1']);
        self::assertStringContainsString('Выберите минимум два стартапа', $body);
    }

    public function testCsvExport(): void
    {
        [$status, $type, $body] = $this->kernel()->handle('GET', '/analytics/export.csv');
        self::assertSame(200, $status);
        self::assertStringContainsString('text/csv', $type);
        $lines = explode("\r\n", $body);
        self::assertSame('Название;Категория;Год;Балл;Оценка', $lines[0]);
        self::assertCount(5, $lines);
        self::assertStringContainsString('Alpha;FinTech', $body);
    }
}
