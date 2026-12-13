<?php
declare(strict_types=1);

namespace App\Tests;

use App\Http\Kernel;
use App\Http\Session;
use App\Repository\InMemoryStartupRepository;
use App\Repository\StartupRepositoryInterface;
use PDOException;
use PHPUnit\Framework\TestCase;

final class KernelTest extends TestCase
{
    private array $store = [];

    private function row(int $id, string $name, int $categoryId, string $category, array $v): array
    {
        return [
            'id' => $id, 'category_id' => $categoryId, 'name' => $name, 'category' => $category, 'description' => 'Описание',
            'founded_year' => 2021, 'website' => 'https://example.test', 'is_demo' => 1,
            'financial' => $v[0], 'market' => $v[1], 'team' => $v[2], 'innovation' => $v[3],
            'competitiveness' => $v[4], 'scalability' => $v[5], 'risk' => $v[6],
            'score' => 69.0, 'rating' => 'B',
        ];
    }

    /** @return array{0:Kernel,1:InMemoryStartupRepository,2:Session} */
    private function make(): array
    {
        $this->store = [];
        $session = new Session($this->store);
        $repo = new InMemoryStartupRepository([
            $this->row(1, 'Alpha', 1, 'FinTech', [80.0, 70.0, 60.0, 90.0, 50.0, 40.0, 30.0]),
            $this->row(2, 'Beta', 2, 'AI', [60.0, 60.0, 60.0, 60.0, 60.0, 60.0, 60.0]),
        ], [['id' => 1, 'name' => 'FinTech'], ['id' => 2, 'name' => 'AI']]);

        return [new Kernel($repo, $session), $repo, $session];
    }

    private function post(string $token, array $override = []): array
    {
        return $override + [
            '_csrf' => $token, 'name' => 'Gamma', 'category_id' => '1', 'description' => 'Достаточно длинное описание',
            'founded_year' => '2022', 'website' => 'https://gamma.example',
            'financial' => '80', 'market' => '70', 'team' => '60', 'innovation' => '90',
            'competitiveness' => '50', 'scalability' => '40', 'risk' => '30',
        ];
    }

    public function testHealthAndAbout(): void
    {
        [$k] = $this->make();
        self::assertSame(200, $k->handle('GET', '/health')[0]);
        self::assertSame(200, $k->handle('GET', '/about')[0]);
    }

    public function testHomeShowsStartupsAndFilter(): void
    {
        [$k] = $this->make();
        [$status, $type, $body] = $k->handle('GET', '/');
        self::assertSame(200, $status);
        self::assertStringContainsString('text/html', $type);
        self::assertStringContainsString('Alpha', $body);
        self::assertStringContainsString('Beta', $body);

        [, , $filtered] = $k->handle('GET', '/', ['category' => 'AI']);
        self::assertStringContainsString('Beta', $filtered);
        self::assertStringNotContainsString('/startups/1"', $filtered);
    }

    public function testStartupPageAndNotFound(): void
    {
        [$k] = $this->make();
        [$status, , $body] = $k->handle('GET', '/startups/1');
        self::assertSame(200, $status);
        self::assertStringContainsString('Alpha', $body);
        self::assertStringContainsString('69,00', $body);
        self::assertSame(404, $k->handle('GET', '/startups/999')[0]);
    }

    public function testApi(): void
    {
        [$k] = $this->make();
        [$status, , $body] = $k->handle('GET', '/api/startups');
        self::assertSame(200, $status);
        self::assertCount(2, json_decode($body, true)['data']);
        self::assertSame(200, $k->handle('GET', '/api/startups/2')[0]);
        self::assertSame(404, $k->handle('GET', '/api/startups/99')[0]);
        self::assertSame(404, $k->handle('GET', '/api/unknown')[0]);
    }

    public function testScoreEndpointAndRoutingErrors(): void
    {
        [$k] = $this->make();
        $ok = $k->handle('GET', '/score', [
            'financial' => 80, 'market' => 70, 'team' => 60, 'innovation' => 90,
            'competitiveness' => 50, 'scalability' => 40, 'risk' => 30,
        ]);
        self::assertSame(200, $ok[0]);
        self::assertEqualsWithDelta(69.0, json_decode($ok[2], true)['score'], 0.001);
        self::assertSame(400, $k->handle('GET', '/score', ['financial' => 'abc'])[0]);
        self::assertSame(404, $k->handle('GET', '/nope')[0]);
        $notAllowed = $k->handle('POST', '/health');
        self::assertSame(405, $notAllowed[0]);
        self::assertSame('GET', $notAllowed[3]['Allow']);
    }

    public function testCreateFormShowsCsrfToken(): void
    {
        [$k, , $session] = $this->make();
        [$status, , $body] = $k->handle('GET', '/startups/new');
        self::assertSame(200, $status);
        self::assertStringContainsString($session->token(), $body);
    }

    public function testCreateWithoutCsrfIsForbidden(): void
    {
        [$k, $repo] = $this->make();
        self::assertSame(403, $k->handle('POST', '/startups', [], $this->post('wrong'))[0]);
        self::assertNull($repo->find(3));
    }

    public function testCreateCalculatesScoreOnServer(): void
    {
        [$k, $repo, $session] = $this->make();
        $r = $k->handle('POST', '/startups', [], $this->post($session->token()));
        self::assertSame(302, $r[0]);
        self::assertSame('/startups/3', $r[3]['Location']);
        $row = $repo->find(3);
        self::assertNotNull($row);
        self::assertEqualsWithDelta(69.0, $row['score'], 0.001);
        self::assertSame('B', $row['rating']);
        self::assertSame('FinTech', $row['category']);
        self::assertStringContainsString('Стартап добавлен', $k->handle('GET', '/startups/3')[2]);
    }

    public function testCreateInvalidReturns422WithMessages(): void
    {
        [$k, $repo, $session] = $this->make();
        $r = $k->handle('POST', '/startups', [], $this->post($session->token(), ['name' => 'A', 'risk' => '500']));
        self::assertSame(422, $r[0]);
        self::assertStringContainsString('Название: от 2 до 150', $r[2]);
        self::assertNull($repo->find(3));
    }

    public function testDuplicateNameRejected(): void
    {
        [$k, , $session] = $this->make();
        $r = $k->handle('POST', '/startups', [], $this->post($session->token(), ['name' => 'alpha']));
        self::assertSame(422, $r[0]);
        self::assertStringContainsString('уже существует', $r[2]);
    }

    public function testUpdateRecalculatesScore(): void
    {
        [$k, $repo, $session] = $this->make();
        self::assertSame(200, $k->handle('GET', '/startups/1/edit')[0]);
        $r = $k->handle('POST', '/startups/1/edit', [], $this->post($session->token(), ['name' => 'Alpha', 'financial' => '100', 'market' => '100', 'team' => '100', 'innovation' => '100', 'competitiveness' => '100', 'scalability' => '100', 'risk' => '0']));
        self::assertSame(302, $r[0]);
        self::assertEqualsWithDelta(100.0, $repo->find(1)['score'], 0.001);
        self::assertSame('A', $repo->find(1)['rating']);
    }

    public function testDeleteRequiresCsrfAndRemoves(): void
    {
        [$k, $repo, $session] = $this->make();
        self::assertSame(403, $k->handle('POST', '/startups/2/delete', [], ['_csrf' => 'x'])[0]);
        self::assertNotNull($repo->find(2));
        self::assertSame(302, $k->handle('POST', '/startups/2/delete', [], ['_csrf' => $session->token()])[0]);
        self::assertNull($repo->find(2));
        self::assertSame(404, $k->handle('POST', '/startups/2/delete', [], ['_csrf' => $session->token()])[0]);
    }

    public function testDatabaseFailureGives503(): void
    {
        $broken = new class implements StartupRepositoryInterface {
            public function ranking(): array { throw new PDOException('down'); }
            public function find(int $id): ?array { throw new PDOException('down'); }
            public function categories(): array { throw new PDOException('down'); }
            public function nameExists(string $name, ?int $exceptId = null): bool { throw new PDOException('down'); }
            public function create(array $data): int { throw new PDOException('down'); }
            public function update(int $id, array $data): void { throw new PDOException('down'); }
            public function delete(int $id): void { throw new PDOException('down'); }
        };
        $store = [];
        $k = new Kernel($broken, new Session($store));
        self::assertSame(503, $k->handle('GET', '/')[0]);
        self::assertSame(503, $k->handle('GET', '/api/startups')[0]);
        self::assertSame(200, $k->handle('GET', '/health')[0]);
    }
}
