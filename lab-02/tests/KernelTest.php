<?php
declare(strict_types=1);

namespace App\Tests;

use App\Http\Kernel;
use App\Repository\InMemoryStartupRepository;
use App\Repository\StartupRepositoryInterface;
use PDOException;
use PHPUnit\Framework\TestCase;

final class KernelTest extends TestCase
{
    private function row(int $id, string $name, string $category, array $v): array
    {
        return [
            'id' => $id, 'name' => $name, 'category' => $category, 'description' => 'Описание',
            'founded_year' => 2021, 'website' => 'https://example.test', 'is_demo' => 1,
            'financial' => $v[0], 'market' => $v[1], 'team' => $v[2], 'innovation' => $v[3],
            'competitiveness' => $v[4], 'scalability' => $v[5], 'risk' => $v[6],
            'score' => 69.0, 'rating' => 'B',
        ];
    }

    private function kernel(): Kernel
    {
        return new Kernel(new InMemoryStartupRepository([
            $this->row(1, 'Alpha', 'FinTech', [80.0, 70.0, 60.0, 90.0, 50.0, 40.0, 30.0]),
            $this->row(2, 'Beta', 'AI', [60.0, 60.0, 60.0, 60.0, 60.0, 60.0, 60.0]),
        ]));
    }

    public function testHealthAndAbout(): void
    {
        self::assertSame(200, $this->kernel()->handle('GET', '/health')[0]);
        self::assertSame(200, $this->kernel()->handle('GET', '/about')[0]);
    }

    public function testHomeShowsStartups(): void
    {
        [$status, $type, $body] = $this->kernel()->handle('GET', '/');
        self::assertSame(200, $status);
        self::assertStringContainsString('text/html', $type);
        self::assertStringContainsString('Alpha', $body);
        self::assertStringContainsString('Beta', $body);
    }

    public function testHomeFilterByCategory(): void
    {
        [, , $body] = $this->kernel()->handle('GET', '/', ['category' => 'AI']);
        self::assertStringContainsString('Beta', $body);
        self::assertStringNotContainsString('/startups/1"', $body);
    }

    public function testStartupPage(): void
    {
        [$status, , $body] = $this->kernel()->handle('GET', '/startups/1');
        self::assertSame(200, $status);
        self::assertStringContainsString('Alpha', $body);
        self::assertStringContainsString('69,00', $body);
        self::assertSame(404, $this->kernel()->handle('GET', '/startups/999')[0]);
    }

    public function testApi(): void
    {
        [$status, , $body] = $this->kernel()->handle('GET', '/api/startups');
        self::assertSame(200, $status);
        self::assertCount(2, json_decode($body, true)['data']);
        self::assertSame(200, $this->kernel()->handle('GET', '/api/startups/2')[0]);
        self::assertSame(404, $this->kernel()->handle('GET', '/api/startups/99')[0]);
        self::assertSame(404, $this->kernel()->handle('GET', '/api/unknown')[0]);
    }

    public function testScoreEndpointAndErrors(): void
    {
        $k = $this->kernel();
        $ok = $k->handle('GET', '/score', [
            'financial' => 80, 'market' => 70, 'team' => 60, 'innovation' => 90,
            'competitiveness' => 50, 'scalability' => 40, 'risk' => 30,
        ]);
        self::assertSame(200, $ok[0]);
        self::assertEqualsWithDelta(69.0, json_decode($ok[2], true)['score'], 0.001);
        self::assertSame(400, $k->handle('GET', '/score', ['financial' => 'abc'])[0]);
        self::assertSame(404, $k->handle('GET', '/nope')[0]);
        self::assertSame(405, $k->handle('POST', '/health')[0]);
    }

    public function testDatabaseFailureGives503(): void
    {
        $broken = new class implements StartupRepositoryInterface {
            public function ranking(): array
            {
                throw new PDOException('down');
            }

            public function find(int $id): ?array
            {
                throw new PDOException('down');
            }
        };
        $k = new Kernel($broken);
        self::assertSame(503, $k->handle('GET', '/')[0]);
        self::assertSame(503, $k->handle('GET', '/api/startups')[0]);
        self::assertSame(200, $k->handle('GET', '/health')[0]);
    }
}
