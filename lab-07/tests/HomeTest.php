<?php
declare(strict_types=1);

namespace App\Tests;

use App\Http\Kernel;
use App\Http\Session;
use App\Repository\InMemoryStartupRepository;
use App\Repository\InMemoryUserRepository;
use PHPUnit\Framework\TestCase;

final class HomeTest extends TestCase
{
    private function kernel(): Kernel
    {
        $names = ['Alpha', 'Beta', 'Gamma', 'Delta', 'Epsilon', 'Zeta', 'Eta', 'Theta'];
        $rows = [];
        foreach ($names as $i => $name) {
            $rows[] = [
                'id' => $i + 1, 'category_id' => 1, 'name' => $name,
                'category' => $i % 2 === 0 ? 'FinTech' : 'AI', 'description' => 'Описание',
                'founded_year' => 2020 + $i, 'website' => 'https://example.test', 'is_demo' => 1,
                'financial' => 70.0, 'market' => 70.0, 'team' => 70.0, 'innovation' => 70.0,
                'competitiveness' => 70.0, 'scalability' => 70.0, 'risk' => 30.0,
                'score' => 90.0 - $i, 'rating' => 'B',
            ];
        }
        $store = [];
        return new Kernel(new InMemoryStartupRepository($rows), new Session($store), null, new InMemoryUserRepository([]));
    }

    public function testPaginationShowsSixPerPage(): void
    {
        [$status, , $body] = $this->kernel()->handle('GET', '/');
        self::assertSame(200, $status);
        self::assertStringContainsString('Alpha', $body);
        self::assertStringContainsString('Zeta', $body);   // шестой по счёту
        self::assertStringNotContainsString('Eta', $body); // седьмой, уже на второй странице
        self::assertStringContainsString('Вперёд', $body);
    }

    public function testSecondPage(): void
    {
        [, , $body] = $this->kernel()->handle('GET', '/', ['page' => 2]);
        self::assertStringContainsString('Eta', $body);
        self::assertStringContainsString('Theta', $body);
    }

    public function testSearch(): void
    {
        [, , $body] = $this->kernel()->handle('GET', '/', ['q' => 'amm']);
        self::assertStringContainsString('Gamma', $body);
        self::assertStringNotContainsString('Beta', $body);
    }

    public function testSortByName(): void
    {
        [, , $body] = $this->kernel()->handle('GET', '/', ['sort' => 'name']);
        self::assertStringContainsString('Alpha', $body);
        self::assertStringContainsString('page=2', $body);
    }

    public function testNoResults(): void
    {
        [, , $body] = $this->kernel()->handle('GET', '/', ['q' => 'неттакого']);
        self::assertStringContainsString('Ничего не найдено', $body);
    }
}
