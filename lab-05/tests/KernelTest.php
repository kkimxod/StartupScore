<?php
declare(strict_types=1);

namespace App\Tests;

use App\Http\Kernel;
use App\Http\Session;
use App\Repository\InMemoryStartupRepository;
use App\Repository\InMemoryUserRepository;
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
        $startups = new InMemoryStartupRepository([
            $this->row(1, 'Alpha', 1, 'FinTech', [80.0, 70.0, 60.0, 90.0, 50.0, 40.0, 30.0]),
            $this->row(2, 'Beta', 2, 'AI', [60.0, 60.0, 60.0, 60.0, 60.0, 60.0, 60.0]),
        ], [['id' => 1, 'name' => 'FinTech'], ['id' => 2, 'name' => 'AI']]);
        $users = new InMemoryUserRepository([
            ['id' => 1, 'name' => 'Иван', 'email' => 'ivan@test.ru', 'password_hash' => password_hash('secret123', PASSWORD_DEFAULT), 'role' => 'user'],
            ['id' => 2, 'name' => 'Админ', 'email' => 'admin@test.ru', 'password_hash' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'admin'],
        ]);
        return [new Kernel($startups, $session, null, $users), $startups, $session];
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

    private function loginAs(Session $session, int $userId): void
    {
        $session->set('user_id', $userId);
    }

    public function testPublicPages(): void
    {
        [$k, , $session] = $this->make();
        self::assertSame(200, $k->handle('GET', '/health')[0]);
        self::assertSame(200, $k->handle('GET', '/about')[0]);

        [, , $home] = $k->handle('GET', '/');
        self::assertStringContainsString('Alpha', $home);
        // Гость не должен видеть кнопку добавления.
        self::assertStringNotContainsString('Добавить стартап', $home);

        $this->loginAs($session, 1);
        [, , $homeAuth] = $k->handle('GET', '/');
        self::assertStringContainsString('Добавить стартап', $homeAuth);
    }

    public function testStartupPageAndFilter(): void
    {
        [$k] = $this->make();
        [$status, , $body] = $k->handle('GET', '/startups/1');
        self::assertSame(200, $status);
        self::assertStringContainsString('Alpha', $body);
        self::assertStringContainsString('69,00', $body);
        self::assertSame(404, $k->handle('GET', '/startups/999')[0]);

        [, , $filtered] = $k->handle('GET', '/', ['category' => 'AI']);
        self::assertStringContainsString('Beta', $filtered);
        self::assertStringNotContainsString('/startups/1"', $filtered);
    }

    public function testApiAndScore(): void
    {
        [$k] = $this->make();
        [, , $body] = $k->handle('GET', '/api/startups');
        self::assertCount(2, json_decode($body, true)['data']);
        self::assertSame(404, $k->handle('GET', '/api/startups/99')[0]);

        $ok = $k->handle('GET', '/score', [
            'financial' => 80, 'market' => 70, 'team' => 60, 'innovation' => 90,
            'competitiveness' => 50, 'scalability' => 40, 'risk' => 30,
        ]);
        self::assertEqualsWithDelta(69.0, json_decode($ok[2], true)['score'], 0.001);
        self::assertSame(405, $k->handle('POST', '/health')[0]);
    }

    public function testGuestsCannotChangeStartups(): void
    {
        [$k, $repo, $session] = $this->make();
        self::assertSame(403, $k->handle('GET', '/startups/new')[0]);
        self::assertSame(403, $k->handle('POST', '/startups', [], $this->post($session->token()))[0]);
        self::assertNull($repo->find(3));
    }

    public function testUserCanCreateAndEdit(): void
    {
        [$k, $repo, $session] = $this->make();
        $this->loginAs($session, 1);

        $r = $k->handle('POST', '/startups', [], $this->post($session->token()));
        self::assertSame(302, $r[0]);
        self::assertSame('/startups/3', $r[3]['Location']);
        $row = $repo->find(3);
        self::assertNotNull($row);
        self::assertEqualsWithDelta(69.0, $row['score'], 0.001);
        self::assertStringContainsString('Стартап добавлен', $k->handle('GET', '/startups/3')[2]);

        self::assertSame(200, $k->handle('GET', '/startups/1/edit')[0]);
        $u = $k->handle('POST', '/startups/1/edit', [], $this->post($session->token(), [
            'name' => 'Alpha', 'financial' => '100', 'market' => '100', 'team' => '100',
            'innovation' => '100', 'competitiveness' => '100', 'scalability' => '100', 'risk' => '0',
        ]));
        self::assertSame(302, $u[0]);
        self::assertEqualsWithDelta(100.0, $repo->find(1)['score'], 0.001);
    }

    public function testInvalidCreateReturns422(): void
    {
        [$k, $repo, $session] = $this->make();
        $this->loginAs($session, 1);
        $r = $k->handle('POST', '/startups', [], $this->post($session->token(), ['name' => 'A', 'risk' => '500']));
        self::assertSame(422, $r[0]);
        self::assertStringContainsString('Название: от 2 до 150', $r[2]);
        self::assertNull($repo->find(3));
    }

    public function testOnlyAdminCanDelete(): void
    {
        [$k, $repo, $session] = $this->make();
        $this->loginAs($session, 1);
        self::assertSame(403, $k->handle('POST', '/startups/2/delete', [], ['_csrf' => $session->token()])[0]);
        self::assertNotNull($repo->find(2));

        $this->loginAs($session, 2);
        self::assertSame(302, $k->handle('POST', '/startups/2/delete', [], ['_csrf' => $session->token()])[0]);
        self::assertNull($repo->find(2));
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
        $k = new Kernel($broken, new Session($store), null, new InMemoryUserRepository([]));
        self::assertSame(503, $k->handle('GET', '/')[0]);
        self::assertSame(200, $k->handle('GET', '/health')[0]);
    }
}
